import {
    AdditiveBlending,
    CanvasTexture,
    Color,
    FrontSide,
    Group,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    PlaneGeometry,
    PointLight,
    ShaderMaterial,
    Sprite,
    SpriteMaterial,
} from 'three';

/** Draw order: mat (0) → aura (1) → dice (2) → edge glow (3), so nothing ever covers the result symbols. */
export const DICE_RENDER_ORDER = 2;
const AURA_RENDER_ORDER = 1;
const EDGE_GLOW_RENDER_ORDER = 3;

const GOLD = new Color(0xffbf2e);

/* ---- Tuning ---- */
const EDGE_GLOW_STRENGTH = 2.2;
const EDGE_GLOW_SHARPNESS = 2.4;
const EDGE_GLOW_SHELL_SCALE = 1.1;
const AURA_SIZE = 2.5;
const AURA_OPACITY = 1;
const FLOOR_GLOW_SIZE = 2.4;
const FLOOR_GLOW_OPACITY = 0.4;
const DICE_GOLD_TINT = 0.07;
const SHINE_LIGHT_INTENSITY = 4.5;
const POP_SCALE = 0.14;
const POP_MS = 550;
const PULSE_SPEED = 4;

const createGlowTexture = () => {
    const canvas = document.createElement('canvas');
    canvas.width = 128;
    canvas.height = 128;
    const context = canvas.getContext('2d');

    const gradient = context.createRadialGradient(64, 64, 0, 64, 64, 64);
    gradient.addColorStop(0, 'rgba(255, 214, 90, 1)');
    gradient.addColorStop(0.4, 'rgba(255, 190, 50, .7)');
    gradient.addColorStop(0.7, 'rgba(255, 160, 20, .25)');
    gradient.addColorStop(1, 'rgba(255, 140, 0, 0)');
    context.fillStyle = gradient;
    context.fillRect(0, 0, 128, 128);

    return new CanvasTexture(canvas);
};

/**
 * Fresnel glow: bright where the surface is seen edge-on, clear where it faces the camera,
 * so the die outline burns gold while the symbol on top stays readable.
 */
const createEdgeGlowMaterial = () => new ShaderMaterial({
    uniforms: {
        uColor: { value: GOLD.clone() },
        uIntensity: { value: 0 },
        uSharpness: { value: EDGE_GLOW_SHARPNESS },
    },
    vertexShader: /* glsl */ `
        varying vec3 vNormal;
        varying vec3 vViewDirection;

        void main() {
            vec4 viewPosition = modelViewMatrix * vec4(position, 1.0);
            vNormal = normalize(normalMatrix * normal);
            vViewDirection = normalize(-viewPosition.xyz);
            gl_Position = projectionMatrix * viewPosition;
        }
    `,
    fragmentShader: /* glsl */ `
        uniform vec3 uColor;
        uniform float uIntensity;
        uniform float uSharpness;
        varying vec3 vNormal;
        varying vec3 vViewDirection;

        void main() {
            float facing = abs(dot(normalize(vNormal), normalize(vViewDirection)));
            float rim = pow(1.0 - facing, uSharpness);
            gl_FragColor = vec4(uColor * rim * uIntensity, 1.0);
        }
    `,
    side: FrontSide,
    transparent: true,
    depthWrite: false,
    blending: AdditiveBlending,
});

/**
 * Golden result effect for the landed dice: a glowing gold edge around every die, a soft aura
 * behind it, a pool of light on the mat, a quick "pop", a warm gold tint and a golden light
 * gliding over the glossy dice. It fades in when the result lands and out on the next round.
 *
 * @param {{
 *     scene: import('three').Scene,
 *     dieMeshes: import('three').Mesh[],
 *     dieMaterials: import('three').MeshPhysicalMaterial[],
 *     surfaceY: number,
 *     dieSize: number,
 * }} options
 */
export const createWinEffects = ({ scene, dieMeshes, dieMaterials, surfaceY, dieSize }) => {
    const group = new Group();
    group.visible = false;
    scene.add(group);

    dieMaterials.forEach((material) => {
        material.emissive.copy(GOLD);
        material.emissiveIntensity = 0;
    });

    /* Kept in the scene at zero intensity so toggling it never forces a shader recompile. */
    const shineLight = new PointLight(GOLD, 0, 6, 1.5);
    scene.add(shineLight);

    const glowTexture = createGlowTexture();
    const edgeGlowMaterial = createEdgeGlowMaterial();

    const glows = dieMeshes.map((dieMesh) => {
        const edgeGlow = new Mesh(dieMesh.geometry, edgeGlowMaterial);
        edgeGlow.scale.setScalar(EDGE_GLOW_SHELL_SCALE);
        edgeGlow.renderOrder = EDGE_GLOW_RENDER_ORDER;
        edgeGlow.visible = false;
        dieMesh.add(edgeGlow);

        /* transparent: false keeps the aura in the opaque pass so render order puts it between mat and dice. */
        const aura = new Sprite(new SpriteMaterial({
            map: glowTexture,
            blending: AdditiveBlending,
            transparent: false,
            depthTest: false,
            depthWrite: false,
            opacity: 0,
        }));
        aura.scale.setScalar(dieSize * AURA_SIZE);
        aura.renderOrder = AURA_RENDER_ORDER;

        const floorGlow = new Mesh(
            new PlaneGeometry(dieSize * FLOOR_GLOW_SIZE, dieSize * FLOOR_GLOW_SIZE),
            new MeshBasicMaterial({ map: glowTexture, transparent: true, depthWrite: false, blending: AdditiveBlending, opacity: 0 }),
        );
        floorGlow.rotation.x = -Math.PI / 2;
        floorGlow.position.y = surfaceY + 0.004;

        group.add(aura, floorGlow);

        return { dieMesh, edgeGlow, aura, floorGlow };
    });

    let isActive = false;
    let strength = 0;
    let startedAt = 0;

    const setVisible = (isVisible) => {
        group.visible = isVisible;
        glows.forEach(({ edgeGlow }) => { edgeGlow.visible = isVisible; });
    };

    return {
        /**
         * @param {import('three').Vector3[]} diePositions where the three dice came to rest
         * @param {number} now
         */
        start(diePositions, now) {
            glows.forEach(({ aura, floorGlow }, index) => {
                const { x, y, z } = diePositions[index];
                aura.position.set(x, y, z);
                floorGlow.position.set(x, floorGlow.position.y, z);
            });
            isActive = true;
            startedAt = now;
            setVisible(true);
        },

        stop() {
            isActive = false;
        },

        update(now, deltaSeconds) {
            if (!group.visible) {
                return;
            }

            strength = MathUtils.damp(strength, isActive ? 1 : 0, isActive ? 8 : 5, deltaSeconds);

            if (!isActive && strength < 0.01) {
                strength = 0;
                setVisible(false);
                shineLight.intensity = 0;
                dieMaterials.forEach((material) => { material.emissiveIntensity = 0; });
                glows.forEach(({ dieMesh }) => dieMesh.scale.setScalar(1));

                return;
            }

            const seconds = now / 1000;
            const pulse = 0.8 + 0.2 * Math.sin(seconds * PULSE_SPEED);

            edgeGlowMaterial.uniforms.uIntensity.value = strength * pulse * EDGE_GLOW_STRENGTH;
            dieMaterials.forEach((material) => { material.emissiveIntensity = strength * DICE_GOLD_TINT; });

            const popProgress = Math.min((now - startedAt) / POP_MS, 1);
            const popScale = isActive ? 1 + POP_SCALE * Math.sin(Math.PI * popProgress) : 1;

            glows.forEach(({ dieMesh, aura, floorGlow }) => {
                dieMesh.scale.setScalar(popScale);
                aura.material.opacity = strength * pulse * AURA_OPACITY;
                floorGlow.material.opacity = strength * pulse * FLOOR_GLOW_OPACITY;
            });

            /* A gold light gliding back and forth above the dice makes the glossy surfaces glint. */
            shineLight.intensity = strength * SHINE_LIGHT_INTENSITY;
            shineLight.position.set(Math.sin(seconds * 1.3) * 2.2, 1.6, 0.9 + Math.cos(seconds * 1.3) * 0.4);
        },
    };
};
