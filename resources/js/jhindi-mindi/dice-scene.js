import {
    DirectionalLight,
    Euler,
    HemisphereLight,
    MathUtils,
    Mesh,
    MeshPhysicalMaterial,
    NeutralToneMapping,
    PCFShadowMap,
    PerspectiveCamera,
    PMREMGenerator,
    PointLight,
    Quaternion,
    Scene,
    SRGBColorSpace,
    Vector3,
    WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { createFaceTexture } from './dice-faces.js';
import { createPlatform, PLATFORM_HALF_WIDTH } from './dice-platform.js';
import { createWinEffects, DICE_RENDER_ORDER } from './dice-win-effects.js';

/*
 * 3D Jhindi Mindi dice.
 *
 * The camera looks down on the table from above. The game script (jhindi-mindi.blade.php)
 * drives the dice with two document events:
 *   jhindi-mindi:dice-idle  - betting is open, dice hover and tumble, showing no result
 *   jhindi-mindi:dice-roll  - detail = { faces: [key, key, key], durationMs }: the dice hop a little
 *                             way up from where they float, drop back onto the table with a small
 *                             bounce and settle with the result symbols facing up when durationMs ends
 */

const DIE_SIZE = 1.05;
const DIE_SPACING = 1.5;
const IDLE_HEIGHT = 0.5;
const IDLE_SPIN_SPEED = { min: 20, max: 22 };
const ROLL_SPIN_MULTIPLIER = 8.6;
/** Highest point of the hop, in world units above the table (a die is 1.05 tall). */
const HOP_PEAK_Y = 1.5;
/** Share of the hop spent going up; the rest is the drop and bounce. */
const HOP_RISE_SHARE = 0.35;
/** Share of the hop over which the spin slows down onto the result face. */
const HOP_SETTLE_SHARE = 0.8;
const CAMERA_FOV = 30;
const CAMERA_ELEVATION = MathUtils.degToRad(72);
/** World area the camera must fit. Bigger numbers pull the camera back, so the mat and dice look smaller. */
const REQUIRED_VIEW = { width: PLATFORM_HALF_WIDTH * 2 + 1.4, height: 3.4 };

/** Extra canvas height (px) below the dice area, matching the .dice-canvas CSS. */
const TABLE_ZONE_EXTRA_PX = 40;

/**
 * Rotation that turns each BoxGeometry face (material order +X, -X, +Y, -Y, +Z, -Z)
 * to face +Z with its symbol upright.
 */
const FACE_TO_FRONT = [
    new Euler(0, -Math.PI / 2, 0),
    new Euler(0, Math.PI / 2, 0),
    new Euler(Math.PI / 2, 0, 0),
    new Euler(-Math.PI / 2, 0, 0),
    new Euler(0, 0, 0),
    new Euler(0, Math.PI, 0),
].map((euler) => new Quaternion().setFromEuler(euler));

/** Lays a +Z face flat on its back so it points up, with the symbol's top towards the far side of the table. */
const FRONT_TO_TOP = new Quaternion().setFromAxisAngle(new Vector3(1, 0, 0), -Math.PI / 2);

const Phase = Object.freeze({ Idle: 'idle', Hopping: 'hopping', Resting: 'resting' });

const easeOutCubic = (progress) => 1 - (1 - progress) ** 3;

const easeInOutCubic = (progress) => (progress < 0.5 ? 4 * progress ** 3 : 1 - (-2 * progress + 2) ** 3 / 2);

const easeOutBounce = (progress) => {
    const n1 = 7.5625;
    const d1 = 2.75;

    if (progress < 1 / d1) {
        return n1 * progress * progress;
    }
    if (progress < 2 / d1) {
        return n1 * (progress -= 1.5 / d1) * progress + 0.75;
    }
    if (progress < 2.5 / d1) {
        return n1 * (progress -= 2.25 / d1) * progress + 0.9375;
    }

    return n1 * (progress -= 2.625 / d1) * progress + 0.984375;
};

const randomUnitVector = () => new Vector3(Math.random() - 0.5, Math.random() - 0.5, Math.random() - 0.5).normalize();

const createRenderer = (canvas) => {
    try {
        return new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    } catch {
        return null;
    }
};

const initDiceScene = (container) => {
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
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFShadowMap;

    const scene = new Scene();
    const pmremGenerator = new PMREMGenerator(renderer);
    scene.environment = pmremGenerator.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.45;
    pmremGenerator.dispose();

    const camera = new PerspectiveCamera(CAMERA_FOV, 1, 0.1, 50);
    const lookTarget = new Vector3(0, 0, 0);

    /* Lighting: warm key light with soft shadows, a fill, and a gold rim from behind. */
    scene.add(new HemisphereLight(0xffe9c4, 0x4a0a0b, 0.7));

    const keyLight = new DirectionalLight(0xfff4e0, 2.4);
    keyLight.position.set(2.5, 6, 4.5);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.set(1024, 1024);
    keyLight.shadow.radius = 5;
    Object.assign(keyLight.shadow.camera, { left: -4, right: 4, top: 4, bottom: -4, near: 1, far: 20 });
    scene.add(keyLight);

    const rimLight = new PointLight(0xf5c842, 14, 12, 1.6);
    rimLight.position.set(0, 2.4, -2.8);
    scene.add(rimLight);

    const anisotropy = renderer.capabilities.getMaxAnisotropy();

    scene.add(createPlatform({ topY: -DIE_SIZE / 2, anisotropy }));

    /* Dice: rounded ivory cubes, one Jhindi Mindi symbol per face, glossy clear-coat finish. */
    const faceMaterials = faceKeys.map((key) => new MeshPhysicalMaterial({
        map: createFaceTexture(key, anisotropy),
        roughness: 0.3,
        clearcoat: 1,
        clearcoatRoughness: 0.12,
    }));
    const dieGeometry = new RoundedBoxGeometry(DIE_SIZE, DIE_SIZE, DIE_SIZE, 6, 0.15);

    const dice = [-DIE_SPACING, 0, DIE_SPACING].map((homeX) => {
        const mesh = new Mesh(dieGeometry, faceMaterials);
        mesh.castShadow = true;
        mesh.renderOrder = DICE_RENDER_ORDER;
        mesh.position.set(homeX, IDLE_HEIGHT, 0);
        mesh.quaternion.setFromEuler(new Euler(Math.random() * Math.PI * 2, Math.random() * Math.PI * 2, 0));
        scene.add(mesh);

        return {
            mesh,
            homeX,
            axis: randomUnitVector(),
            wander: randomUnitVector(),
            baseSpeed: MathUtils.randFloat(IDLE_SPIN_SPEED.min, IDLE_SPIN_SPEED.max) * (prefersReducedMotion ? 0.3 : 1),
            speed: 0,
            phaseOffset: Math.random() * Math.PI * 2,
            spinQuaternion: new Quaternion(),
            resultQuaternion: new Quaternion(),
            from: new Vector3(),
            restAt: new Vector3(),
        };
    });

    const winEffects = createWinEffects({
        scene,
        dieMeshes: dice.map((die) => die.mesh),
        dieMaterials: faceMaterials,
        surfaceY: -DIE_SIZE / 2,
        dieSize: DIE_SIZE,
    });

    let phase = Phase.Idle;
    let hopStartedAt = 0;
    let landsAt = 0;

    /**
     * Orientation that leaves the given symbol facing up, turned a little at random
     * so the three dice don't sit perfectly identical.
     */
    const resultQuaternion = (symbolKey) => {
        const faceIndex = Math.max(faceKeys.indexOf(symbolKey), 0);
        const naturalTwist = new Quaternion().setFromAxisAngle(new Vector3(0, 1, 0), MathUtils.degToRad(MathUtils.randFloatSpread(24)));

        return naturalTwist.multiply(FRONT_TO_TOP).multiply(FACE_TO_FRONT[faceIndex]);
    };

    const rotationStep = new Quaternion();

    const spin = (die, quaternion, deltaSeconds) => {
        die.axis.applyAxisAngle(die.wander, deltaSeconds * 1.4).normalize();
        rotationStep.setFromAxisAngle(die.axis, die.speed * deltaSeconds);
        quaternion.premultiply(rotationStep);
    };

    /**
     * Height during the hop: ease up to the peak, then drop back with a bounce onto the table.
     */
    const hopHeight = (die, progress) => {
        if (progress < HOP_RISE_SHARE) {
            return MathUtils.lerp(die.from.y, HOP_PEAK_Y, easeOutCubic(progress / HOP_RISE_SHARE));
        }

        return MathUtils.lerp(HOP_PEAK_Y, die.restAt.y, easeOutBounce((progress - HOP_RISE_SHARE) / (1 - HOP_RISE_SHARE)));
    };

    const update = (now, deltaSeconds) => {
        const seconds = now / 1000;

        dice.forEach((die) => {
            const { mesh } = die;

            if (phase === Phase.Idle) {
                die.speed = MathUtils.damp(die.speed, die.baseSpeed, 4, deltaSeconds);
                spin(die, mesh.quaternion, deltaSeconds);
                const bob = prefersReducedMotion ? 0 : Math.sin(seconds * 1.8 + die.phaseOffset) * 0.09;
                mesh.position.y = MathUtils.damp(mesh.position.y, IDLE_HEIGHT + bob, 6, deltaSeconds);
                mesh.position.x = MathUtils.damp(mesh.position.x, die.homeX, 6, deltaSeconds);
                mesh.position.z = MathUtils.damp(mesh.position.z, 0, 6, deltaSeconds);
            } else if (phase === Phase.Hopping) {
                /* A short hop: up a little, back down onto the table, spin easing onto the result face. */
                const progress = Math.min((now - hopStartedAt) / (landsAt - hopStartedAt), 1);
                const settleProgress = Math.min(progress / HOP_SETTLE_SHARE, 1);
                const travelProgress = easeInOutCubic(progress);

                die.speed = die.baseSpeed * ROLL_SPIN_MULTIPLIER * (1 - settleProgress);
                spin(die, die.spinQuaternion, deltaSeconds);
                mesh.quaternion.slerpQuaternions(die.spinQuaternion, die.resultQuaternion, easeInOutCubic(settleProgress));

                mesh.position.set(
                    MathUtils.lerp(die.from.x, die.restAt.x, travelProgress),
                    hopHeight(die, progress),
                    MathUtils.lerp(die.from.z, die.restAt.z, travelProgress),
                );

                if (progress === 1) {
                    die.speed = 0;
                }
            }
        });

        if (phase === Phase.Hopping && now >= landsAt) {
            phase = Phase.Resting;
            winEffects.start(dice.map((die) => die.restAt), now);
        }

        winEffects.update(now, deltaSeconds);
    };

    /**
     * The canvas reaches up over the symbol board so the hopping dice are never clipped.
     * The camera frames only the table zone at the bottom and the rest is a view offset above it.
     */
    const resize = () => {
        const { clientWidth: width, clientHeight: height } = canvas;

        if (width === 0 || height === 0) {
            return;
        }

        const tableZoneHeight = Math.min(height, container.clientHeight + TABLE_ZONE_EXTRA_PX);
        const tableAspect = width / tableZoneHeight;

        renderer.setSize(width, height, false);

        const halfFovTangent = Math.tan(MathUtils.degToRad(CAMERA_FOV / 2));
        const visibleHeight = Math.max(REQUIRED_VIEW.height, REQUIRED_VIEW.width / tableAspect);
        const distance = visibleHeight / (2 * halfFovTangent);

        camera.position.set(0, lookTarget.y + Math.sin(CAMERA_ELEVATION) * distance, Math.cos(CAMERA_ELEVATION) * distance);
        camera.lookAt(lookTarget);
        camera.setViewOffset(width, tableZoneHeight, 0, tableZoneHeight - height, width, height);
    };

    new ResizeObserver(resize).observe(canvas);
    resize();

    let previousFrameAt = performance.now();

    renderer.setAnimationLoop((now) => {
        /* The first frame timestamp can be earlier than the time captured at start-up, so clamp at 0. */
        const deltaSeconds = MathUtils.clamp((now - previousFrameAt) / 1000, 0, 0.05);
        previousFrameAt = now;
        update(now, deltaSeconds);
        renderer.render(scene, camera);
    });

    document.addEventListener('jhindi-mindi:dice-idle', () => {
        phase = Phase.Idle;
        winEffects.stop();
    });

    document.addEventListener('jhindi-mindi:dice-roll', (event) => {
        const now = performance.now();
        phase = Phase.Hopping;
        winEffects.stop();
        hopStartedAt = now;
        landsAt = now + event.detail.durationMs;

        dice.forEach((die, index) => {
            die.from.copy(die.mesh.position);
            die.spinQuaternion.copy(die.mesh.quaternion);
            die.resultQuaternion.copy(resultQuaternion(event.detail.faces[index]));
            die.restAt.set(die.homeX + MathUtils.randFloatSpread(0.25), 0, MathUtils.randFloatSpread(0.4));
        });
    });

    /* Keep the flat fallback dice on screen until every 3D shader is compiled, so the table never shows up empty. */
    const revealScene = () => container.classList.add('has-3d-dice');
    renderer.compileAsync(scene, camera).then(revealScene, revealScene);
};

const diceContainer = document.querySelector('[data-dice-3d]');

if (diceContainer) {
    initDiceScene(diceContainer);
}
