import {
    AddEquation,
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    Color,
    CustomBlending,
    DirectionalLight,
    HemisphereLight,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshPhysicalMaterial,
    NeutralToneMapping,
    OneFactor,
    PerspectiveCamera,
    PlaneGeometry,
    PMREMGenerator,
    PointLight,
    Points,
    PointsMaterial,
    Quaternion,
    RingGeometry,
    Scene,
    SrcAlphaFactor,
    SRGBColorSpace,
    Vector3,
    WebGLRenderer,
    ZeroFactor,
} from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { createFaceTexture, FACE_TO_FRONT } from './dice-faces.js';
import { createWinEffects, DICE_RENDER_ORDER } from './dice-win-effects.js';

/*
 * The welcome page dice show, on a loop:
 *   orbit   - the three dice circle a glowing golden magic ring, tumbling slowly, embers rising
 *   gather  - they swirl faster and tighter, pulled up into the middle
 *   burst   - they fly out into a row, spinning down until their symbols face the viewer
 *   show    - they land with a shockwave, a flash and a shower of sparks, then float, glowing gold
 *   release - they drift back out onto the ring and the show starts again
 * Every other round lands a triple. With reduced motion the dice simply sit in a row.
 */

const DIE_SIZE = 1;
const ORBIT_RADIUS = 1.55;
const ORBIT_TILT = 0.14;
/** Squashes the orbit front-to-back so the nearest die doesn't loom over the page. */
const ORBIT_DEPTH = 0.72;
const GATHER_RADIUS = 0.45;
const GATHER_LIFT = 0.35;
const ROW_SPACING = 1.42;
const ROW_Y = 0.05;
const ROW_Z = 0.35;
const HALO_Y = -0.85;

const ORBIT_SPEED = 0.85;
const GATHER_ORBIT_SPEED = 7;
const TUMBLE_SPEED = 1.6;
const GATHER_TUMBLE_SPEED = 15;

const PHASES = ['orbit', 'gather', 'burst', 'show', 'release'];
const PHASE_MS = { orbit: 3000, gather: 650, burst: 950, show: 2600, release: 950 };
/** How long the floating motion takes to fade in after landing, so the dice don't jump. */
const SHOW_EASE_IN_MS = 700;

const CAMERA_FOV = 30;
const CAMERA_ELEVATION = MathUtils.degToRad(22);
const LOOK_TARGET = new Vector3(0, -0.15, 0);
/** World area (width × height) the camera always keeps in view. */
const REQUIRED_VIEW = { width: 6, height: 3.9 };

const SPARK_CAPACITY = 360;
const EMBERS_PER_SECOND = 16;
const SPARKS_PER_DIE = 28;
const SHOCKWAVE_MS = 850;
const SHOCKWAVE_STAGGER_MS = 140;
const FLASH_INTENSITY = 6;

const UP = new Vector3(0, 1, 0);
const RIGHT = new Vector3(1, 0, 0);
const SPARK_COLORS = [new Color(1, 0.8, 0.32), new Color(1, 0.95, 0.72), new Color(1, 0.5, 0.18)];

/**
 * Additive light that leaves the canvas alpha alone. Plain additive blending also adds to alpha,
 * so a fading spark over an empty part of the transparent canvas would darken the page behind it.
 */
const GLOW_BLENDING = {
    blending: CustomBlending,
    blendEquation: AddEquation,
    blendSrc: SrcAlphaFactor,
    blendDst: OneFactor,
    blendSrcAlpha: ZeroFactor,
    blendDstAlpha: OneFactor,
};

const easeInCubic = (progress) => progress ** 3;

const easeOutCubic = (progress) => 1 - (1 - progress) ** 3;

const easeInOutCubic = (progress) => (progress < 0.5 ? 4 * progress ** 3 : 1 - (-2 * progress + 2) ** 3 / 2);

const easeOutBack = (progress) => {
    const overshoot = 1.5;

    return 1 + (overshoot + 1) * (progress - 1) ** 3 + overshoot * (progress - 1) ** 2;
};

const randomUnitVector = () => new Vector3(Math.random() - 0.5, Math.random() - 0.5, Math.random() - 0.5).normalize();

const shuffle = (items) => [...items].sort(() => Math.random() - 0.5);

const createCanvasTexture = (size, paint) => {
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    paint(canvas.getContext('2d'), size);

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;

    return texture;
};

/** A soft white-gold dot with a four-point twinkle. */
const createSparkTexture = () => createCanvasTexture(64, (context, size) => {
    const half = size / 2;
    const glow = context.createRadialGradient(half, half, 0, half, half, half);
    glow.addColorStop(0, 'rgba(255, 255, 255, 1)');
    glow.addColorStop(0.25, 'rgba(255, 230, 150, .85)');
    glow.addColorStop(1, 'rgba(255, 170, 40, 0)');
    context.fillStyle = glow;
    context.fillRect(0, 0, size, size);

    context.fillStyle = 'rgba(255, 250, 220, .9)';
    context.beginPath();
    context.moveTo(half, 0);
    context.quadraticCurveTo(half, half, size, half);
    context.quadraticCurveTo(half, half, half, size);
    context.quadraticCurveTo(half, half, 0, half);
    context.quadraticCurveTo(half, half, half, 0);
    context.fill();
});

const createGlowTexture = () => createCanvasTexture(128, (context, size) => {
    const half = size / 2;
    const glow = context.createRadialGradient(half, half, 0, half, half, half);
    glow.addColorStop(0, 'rgba(255, 200, 80, 1)');
    glow.addColorStop(0.5, 'rgba(255, 160, 30, .35)');
    glow.addColorStop(1, 'rgba(255, 140, 0, 0)');
    context.fillStyle = glow;
    context.fillRect(0, 0, size, size);
});

/** A golden "magic circle": double rings, a dashed band, diamonds and a star at the centre. */
const createMagicCircleTexture = () => createCanvasTexture(1024, (context, size) => {
    const half = size / 2;
    const ring = (radius, width, alpha) => {
        context.strokeStyle = `rgba(255, 210, 90, ${alpha})`;
        context.lineWidth = width;
        context.beginPath();
        context.arc(half, half, radius, 0, Math.PI * 2);
        context.stroke();
    };

    context.shadowColor = 'rgba(255, 180, 40, 1)';
    context.shadowBlur = 18;

    ring(half * 0.94, 10, 1);
    ring(half * 0.86, 4, 0.8);
    ring(half * 0.42, 5, 0.75);

    context.setLineDash([26, 18]);
    ring(half * 0.72, 8, 0.6);
    context.setLineDash([]);

    context.fillStyle = 'rgba(255, 225, 120, 1)';
    for (let index = 0; index < 12; index++) {
        const angle = (index / 12) * Math.PI * 2;
        const radius = half * 0.9;
        const markSize = index % 3 === 0 ? 22 : 12;
        context.save();
        context.translate(half + Math.cos(angle) * radius, half + Math.sin(angle) * radius);
        context.rotate(angle);
        context.beginPath();
        context.moveTo(-markSize, 0);
        context.lineTo(0, -markSize * 0.6);
        context.lineTo(markSize, 0);
        context.lineTo(0, markSize * 0.6);
        context.fill();
        context.restore();
    }

    context.strokeStyle = 'rgba(255, 210, 90, .55)';
    context.lineWidth = 4;
    [-Math.PI / 2, Math.PI / 2].forEach((startAngle) => {
        context.beginPath();
        for (let corner = 0; corner < 3; corner++) {
            const angle = startAngle + (corner * Math.PI * 2) / 3;
            context.lineTo(half + Math.cos(angle) * half * 0.42, half + Math.sin(angle) * half * 0.42);
        }
        context.closePath();
        context.stroke();
    });
});

/**
 * Additive golden sparks: slow embers rising from the ring and fast bursts when the dice land.
 */
const createSparks = (texture) => {
    const positions = new Float32Array(SPARK_CAPACITY * 3);
    const colors = new Float32Array(SPARK_CAPACITY * 3);
    const velocities = new Float32Array(SPARK_CAPACITY * 3);
    const ages = new Float32Array(SPARK_CAPACITY);
    const lifetimes = new Float32Array(SPARK_CAPACITY);
    const gravities = new Float32Array(SPARK_CAPACITY);
    const drags = new Float32Array(SPARK_CAPACITY);
    const tints = new Array(SPARK_CAPACITY).fill(SPARK_COLORS[0]);

    const geometry = new BufferGeometry();
    geometry.setAttribute('position', new BufferAttribute(positions, 3));
    geometry.setAttribute('color', new BufferAttribute(colors, 3));

    const points = new Points(geometry, new PointsMaterial({
        size: 0.17,
        map: texture,
        vertexColors: true,
        transparent: true,
        depthWrite: false,
        ...GLOW_BLENDING,
    }));
    points.frustumCulled = false;
    points.renderOrder = DICE_RENDER_ORDER + 2;

    let nextSlot = 0;

    /**
     * @param {Vector3} position
     * @param {Vector3} velocity
     * @param {{lifetime: number, gravity: number, drag: number}} motion
     */
    const spawn = (position, velocity, { lifetime, gravity, drag }) => {
        const slot = nextSlot;
        nextSlot = (nextSlot + 1) % SPARK_CAPACITY;

        position.toArray(positions, slot * 3);
        velocity.toArray(velocities, slot * 3);
        ages[slot] = 0;
        lifetimes[slot] = lifetime;
        gravities[slot] = gravity;
        drags[slot] = drag;
        tints[slot] = SPARK_COLORS[Math.floor(Math.random() * SPARK_COLORS.length)];
    };

    return {
        points,
        spawn,

        update(deltaSeconds) {
            for (let slot = 0; slot < SPARK_CAPACITY; slot++) {
                if (lifetimes[slot] === 0) {
                    continue;
                }

                ages[slot] += deltaSeconds;
                const lifeRatio = ages[slot] / lifetimes[slot];

                if (lifeRatio >= 1) {
                    lifetimes[slot] = 0;
                    colors.fill(0, slot * 3, slot * 3 + 3);
                    continue;
                }

                const offset = slot * 3;
                const keep = Math.max(1 - drags[slot] * deltaSeconds, 0);
                velocities[offset + 1] += gravities[slot] * deltaSeconds;

                for (let axis = 0; axis < 3; axis++) {
                    velocities[offset + axis] *= keep;
                    positions[offset + axis] += velocities[offset + axis] * deltaSeconds;
                }

                /* Quick fade in, long fade out, with a little twinkle. */
                const twinkle = 0.75 + 0.25 * Math.sin(ages[slot] * 22 + slot);
                const brightness = Math.min(1, lifeRatio * 7) * (1 - lifeRatio) ** 1.2 * twinkle;
                const tint = tints[slot];
                colors[offset] = tint.r * brightness;
                colors[offset + 1] = tint.g * brightness;
                colors[offset + 2] = tint.b * brightness;
            }

            geometry.attributes.position.needsUpdate = true;
            geometry.attributes.color.needsUpdate = true;
        },
    };
};

const createRenderer = (canvas) => {
    try {
        return new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    } catch {
        return null;
    }
};

const initWelcomeDice = (container) => {
    const canvas = container.querySelector('[data-dice-canvas]');
    const renderer = createRenderer(canvas);

    if (! renderer) {
        return;
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const faceKeys = JSON.parse(container.dataset.diceFaces);

    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = NeutralToneMapping;

    const scene = new Scene();
    const pmremGenerator = new PMREMGenerator(renderer);
    scene.environment = pmremGenerator.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.5;
    pmremGenerator.dispose();

    const camera = new PerspectiveCamera(CAMERA_FOV, 1, 0.1, 50);

    /* Warm stage lighting, a gold rim from behind and a flash light that fires on landing. */
    scene.add(new HemisphereLight(0xffe9c4, 0x4a0a0b, 0.8));

    const keyLight = new DirectionalLight(0xfff4e0, 2.3);
    keyLight.position.set(2, 5, 5);
    scene.add(keyLight);

    const rimLight = new PointLight(0xf5c842, 16, 12, 1.6);
    rimLight.position.set(0, 2.2, -2.6);
    scene.add(rimLight);

    const flashLight = new PointLight(0xffd36b, 0, 8, 1.5);
    flashLight.position.set(0, 2.4, 1.2);
    scene.add(flashLight);

    /* The magic circle the dice orbit, with a pool of light under it. */
    const glowTexture = createGlowTexture();

    const haloGlow = new Mesh(
        new PlaneGeometry(ORBIT_RADIUS * 3.4, ORBIT_RADIUS * 3.4),
        new MeshBasicMaterial({ map: glowTexture, transparent: true, depthWrite: false, ...GLOW_BLENDING, opacity: 0.5 }),
    );
    haloGlow.rotation.x = -Math.PI / 2;
    haloGlow.position.y = HALO_Y - 0.01;

    const magicCircle = new Mesh(
        new PlaneGeometry(ORBIT_RADIUS * 2.5, ORBIT_RADIUS * 2.5),
        new MeshBasicMaterial({ map: createMagicCircleTexture(), transparent: true, depthWrite: false, ...GLOW_BLENDING }),
    );
    magicCircle.rotation.x = -Math.PI / 2;
    magicCircle.position.y = HALO_Y;
    scene.add(haloGlow, magicCircle);

    /* Shockwave rings that burst out behind the dice when they land. */
    const shockwaves = [0, 1].map(() => {
        const ring = new Mesh(
            new RingGeometry(0.9, 1, 96),
            new MeshBasicMaterial({ color: 0xffd36b, transparent: true, depthWrite: false, ...GLOW_BLENDING, opacity: 0 }),
        );
        ring.position.set(0, ROW_Y, ROW_Z - 0.6);
        ring.visible = false;
        scene.add(ring);

        return ring;
    });

    const sparks = createSparks(createSparkTexture());
    scene.add(sparks.points);

    /* Dice: the same rounded, glossy ivory dice and symbols as the game table. */
    const anisotropy = renderer.capabilities.getMaxAnisotropy();
    const faceMaterials = faceKeys.map((key) => new MeshPhysicalMaterial({
        map: createFaceTexture(key, anisotropy),
        roughness: 0.28,
        clearcoat: 1,
        clearcoatRoughness: 0.1,
    }));
    const dieGeometry = new RoundedBoxGeometry(DIE_SIZE, DIE_SIZE, DIE_SIZE, 6, 0.15);

    const dice = [0, 1, 2].map((index) => {
        const mesh = new Mesh(dieGeometry, faceMaterials);
        mesh.renderOrder = DICE_RENDER_ORDER;
        mesh.quaternion.setFromAxisAngle(randomUnitVector(), Math.random() * Math.PI * 2);
        scene.add(mesh);

        return {
            mesh,
            index,
            axis: randomUnitVector(),
            wander: randomUnitVector(),
            spinSpeed: TUMBLE_SPEED,
            spinQuaternion: new Quaternion(),
            resultQuaternion: new Quaternion(),
            from: new Vector3(),
            rowAt: new Vector3((index - 1) * ROW_SPACING, ROW_Y, ROW_Z),
        };
    });

    const winEffects = createWinEffects({
        scene,
        dieMeshes: dice.map((die) => die.mesh),
        dieMaterials: faceMaterials,
        surfaceY: ROW_Y - DIE_SIZE / 2 - 0.05,
        dieSize: DIE_SIZE,
    });

    /**
     * Orientation that shows the symbol to the viewer, tipped back a little so the top of the die
     * shows too, and with the outer dice turned slightly towards the middle. The faces never point
     * straight at the camera, where the glossy coat would mirror the light behind the viewer.
     */
    const resultQuaternion = (symbolKey, index) => {
        const faceIndex = Math.max(faceKeys.indexOf(symbolKey), 0);
        const turnInwards = new Quaternion().setFromAxisAngle(UP, MathUtils.degToRad((1 - index) * 16 + (index === 1 ? 7 : 0) + MathUtils.randFloatSpread(6)));
        const tipBack = new Quaternion().setFromAxisAngle(RIGHT, -CAMERA_ELEVATION * 0.35);

        return turnInwards.multiply(tipBack).multiply(FACE_TO_FRONT[faceIndex]);
    };

    /** Every other round all three dice land on the same symbol; the others show three different ones. */
    const pickFaces = (round) => {
        if (round % 2 === 0) {
            const symbol = faceKeys[Math.floor(Math.random() * faceKeys.length)];

            return [symbol, symbol, symbol];
        }

        return shuffle(faceKeys).slice(0, 3);
    };

    let clockMs = 0;
    let phaseIndex = 0;
    let phaseStartedAt = 0;
    let landedAt = -Infinity;
    let round = 0;
    let orbitAngle = 0;
    let haloStrength = 1;
    let emberBudget = 0;

    const orbitPosition = (die, radius, lift, target) => {
        const angle = orbitAngle + (die.index * Math.PI * 2) / 3;
        const bob = Math.sin(clockMs / 1000 * 2 + die.index * 2.1) * 0.08;

        return target.set(
            Math.sin(angle) * radius,
            0.1 + lift + bob + Math.sin(angle) * radius * ORBIT_TILT,
            Math.cos(angle) * radius * ORBIT_DEPTH,
        );
    };

    const rotationStep = new Quaternion();
    const scratchVector = new Vector3();
    const scratchQuaternion = new Quaternion();

    const spin = (die, quaternion, deltaSeconds) => {
        die.axis.applyAxisAngle(die.wander, deltaSeconds * 1.4).normalize();
        rotationStep.setFromAxisAngle(die.axis, die.spinSpeed * deltaSeconds);
        quaternion.premultiply(rotationStep);
    };

    const spawnEmbers = (deltaSeconds) => {
        emberBudget += deltaSeconds * EMBERS_PER_SECOND;

        while (emberBudget >= 1) {
            emberBudget -= 1;
            const angle = Math.random() * Math.PI * 2;
            const radius = ORBIT_RADIUS * MathUtils.randFloat(0.3, 1.15);

            sparks.spawn(
                scratchVector.set(Math.sin(angle) * radius, HALO_Y, Math.cos(angle) * radius),
                new Vector3(MathUtils.randFloatSpread(0.2), MathUtils.randFloat(0.4, 0.9), MathUtils.randFloatSpread(0.2)),
                { lifetime: MathUtils.randFloat(2.4, 3.8), gravity: 0.05, drag: 0 },
            );
        }
    };

    const burstSparks = () => {
        dice.forEach((die) => {
            for (let count = 0; count < SPARKS_PER_DIE; count++) {
                const velocity = randomUnitVector().multiplyScalar(MathUtils.randFloat(1.6, 3.8));
                velocity.y += 1.2;
                sparks.spawn(die.rowAt, velocity, { lifetime: MathUtils.randFloat(0.7, 1.4), gravity: -3.4, drag: 1.6 });
            }
        });
    };

    const enterPhase = (index) => {
        phaseIndex = index;
        phaseStartedAt = clockMs;
        const phase = PHASES[phaseIndex];

        if (phase === 'orbit') {
            round++;
        } else if (phase === 'burst') {
            const faces = pickFaces(round);
            dice.forEach((die) => {
                die.from.copy(die.mesh.position);
                die.spinQuaternion.copy(die.mesh.quaternion);
                die.resultQuaternion.copy(resultQuaternion(faces[die.index], die.index));
            });
        } else if (phase === 'show') {
            landedAt = clockMs;
            winEffects.start(dice.map((die) => die.rowAt), clockMs);
            burstSparks();
        } else if (phase === 'release') {
            winEffects.stop();
            dice.forEach((die) => die.from.copy(die.mesh.position));
        }
    };

    const updateDie = (die, phase, progress, deltaSeconds) => {
        const { mesh } = die;
        const seconds = clockMs / 1000;

        if (phase === 'orbit') {
            die.spinSpeed = TUMBLE_SPEED;
            spin(die, mesh.quaternion, deltaSeconds);
            orbitPosition(die, ORBIT_RADIUS, 0, mesh.position);
        } else if (phase === 'gather') {
            const pull = easeInCubic(progress);
            die.spinSpeed = MathUtils.lerp(TUMBLE_SPEED, GATHER_TUMBLE_SPEED, pull);
            spin(die, mesh.quaternion, deltaSeconds);
            orbitPosition(die, MathUtils.lerp(ORBIT_RADIUS, GATHER_RADIUS, pull), GATHER_LIFT * easeOutCubic(progress), mesh.position);
        } else if (phase === 'burst') {
            /* Shoot out into the row with a little overshoot, spinning down onto the result face. */
            const settle = Math.min(progress / 0.85, 1);
            die.spinSpeed = GATHER_TUMBLE_SPEED * (1 - settle);
            spin(die, die.spinQuaternion, deltaSeconds);
            mesh.quaternion.slerpQuaternions(die.spinQuaternion, die.resultQuaternion, easeOutCubic(settle));

            const travel = easeOutBack(progress);
            mesh.position.set(
                MathUtils.lerp(die.from.x, die.rowAt.x, travel),
                MathUtils.lerp(die.from.y, die.rowAt.y, easeOutCubic(progress)) + Math.sin(Math.PI * progress) * 0.5,
                MathUtils.lerp(die.from.z, die.rowAt.z, travel),
            );
        } else if (phase === 'show') {
            const easeIn = easeInOutCubic(Math.min((clockMs - phaseStartedAt) / SHOW_EASE_IN_MS, 1));
            const sway = Math.sin(seconds * 1.5 + die.index * 1.3) * 0.14 * easeIn;
            mesh.quaternion.copy(scratchQuaternion.setFromAxisAngle(UP, sway)).multiply(die.resultQuaternion);
            mesh.position.copy(die.rowAt);
            mesh.position.y += Math.sin(seconds * 2.2 + die.index * 1.7) * 0.07 * easeIn;
        } else if (phase === 'release') {
            const drift = easeInOutCubic(progress);
            die.spinSpeed = TUMBLE_SPEED * drift;
            spin(die, mesh.quaternion, deltaSeconds);
            mesh.position.lerpVectors(die.from, orbitPosition(die, ORBIT_RADIUS, 0, scratchVector), drift);
        }
    };

    const updateLanding = () => {
        const sinceLanding = clockMs - landedAt;

        shockwaves.forEach((ring, index) => {
            const ringProgress = (sinceLanding - index * SHOCKWAVE_STAGGER_MS) / SHOCKWAVE_MS;
            ring.visible = ringProgress >= 0 && ringProgress < 1;

            if (ring.visible) {
                ring.scale.setScalar(MathUtils.lerp(0.5, 2.6, easeOutCubic(ringProgress)));
                ring.material.opacity = (1 - ringProgress) ** 2 * (index === 0 ? 1 : 0.6);
            }
        });

        flashLight.intensity = FLASH_INTENSITY * Math.exp(-Math.max(sinceLanding, 0) / 260);
    };

    const update = (deltaSeconds) => {
        clockMs += deltaSeconds * 1000;

        const phase = PHASES[phaseIndex];
        const progress = Math.min((clockMs - phaseStartedAt) / PHASE_MS[phase], 1);

        if (phase === 'orbit' || phase === 'release') {
            orbitAngle += ORBIT_SPEED * deltaSeconds;
        } else if (phase === 'gather') {
            orbitAngle += MathUtils.lerp(ORBIT_SPEED, GATHER_ORBIT_SPEED, easeInCubic(progress)) * deltaSeconds;
        }

        dice.forEach((die) => updateDie(die, phase, progress, deltaSeconds));

        /* The magic circle burns brightest while the dice swirl, and dims while they show their result. */
        const haloTarget = { orbit: 1, gather: 1.6, burst: 0.5, show: 0.35, release: 1 }[phase];
        haloStrength = MathUtils.damp(haloStrength, haloTarget, 4, deltaSeconds);
        const pulse = 0.85 + 0.15 * Math.sin(clockMs / 1000 * 3);
        magicCircle.material.opacity = Math.min(haloStrength * pulse, 1);
        haloGlow.material.opacity = 0.45 * haloStrength * pulse;
        magicCircle.rotation.z += deltaSeconds * (phase === 'gather' ? 2.5 : 0.35);

        spawnEmbers(deltaSeconds);
        sparks.update(deltaSeconds);
        updateLanding();
        winEffects.update(clockMs, deltaSeconds);

        if (progress === 1) {
            enterPhase((phaseIndex + 1) % PHASES.length);
        }
    };

    const resize = () => {
        const { clientWidth: width, clientHeight: height } = canvas;

        if (width === 0 || height === 0) {
            return;
        }

        renderer.setSize(width, height, false);

        const halfFovTangent = Math.tan(MathUtils.degToRad(CAMERA_FOV / 2));
        const visibleHeight = Math.max(REQUIRED_VIEW.height, REQUIRED_VIEW.width / (width / height));
        const distance = visibleHeight / (2 * halfFovTangent);

        camera.aspect = width / height;
        camera.position.set(0, LOOK_TARGET.y + Math.sin(CAMERA_ELEVATION) * distance, Math.cos(CAMERA_ELEVATION) * distance);
        camera.lookAt(LOOK_TARGET);
        camera.updateProjectionMatrix();
        shockwaves.forEach((ring) => ring.quaternion.copy(camera.quaternion));

        if (prefersReducedMotion) {
            renderer.render(scene, camera);
        }
    };

    if (prefersReducedMotion) {
        /* No show: the three dice simply sit in a row, symbols facing the viewer. */
        const restingFaces = shuffle(faceKeys).slice(0, 3);
        dice.forEach((die) => {
            die.mesh.position.copy(die.rowAt);
            die.mesh.quaternion.copy(resultQuaternion(restingFaces[die.index], die.index));
        });
    } else {
        dice.forEach((die) => orbitPosition(die, ORBIT_RADIUS, 0, die.mesh.position));
    }

    new ResizeObserver(resize).observe(canvas);
    resize();

    let previousFrameAt = performance.now();

    const animate = (now) => {
        /* The first frame timestamp can be earlier than the time captured at start-up, so clamp at 0. */
        const deltaSeconds = MathUtils.clamp((now - previousFrameAt) / 1000, 0, 0.05);
        previousFrameAt = now;
        update(deltaSeconds);
        renderer.render(scene, camera);
    };

    /* Only animate while the dice are on screen. */
    if (! prefersReducedMotion) {
        new IntersectionObserver(([entry]) => {
            previousFrameAt = performance.now();
            renderer.setAnimationLoop(entry.isIntersecting ? animate : null);
        }).observe(container);
    }

    /* Keep the flat fallback dice on screen until every 3D shader is compiled, so the stage never shows up empty. */
    const revealScene = () => {
        container.classList.add('has-3d-dice');
        resize();
    };
    renderer.compileAsync(scene, camera).then(revealScene, revealScene);
};

const diceContainer = document.querySelector('[data-welcome-dice]');

if (diceContainer) {
    initWelcomeDice(diceContainer);
}
