import {
    DirectionalLight,
    HemisphereLight,
    MathUtils,
    Mesh,
    MeshPhysicalMaterial,
    NeutralToneMapping,
    PCFShadowMap,
    PerspectiveCamera,
    PlaneGeometry,
    PMREMGenerator,
    PointLight,
    Scene,
    ShadowMaterial,
    SRGBColorSpace,
    Vector3,
    WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { createFaceTexture } from './dice-faces.js';

/*
 * Still 3D dice lying on the login / register floor: the same rounded ivory dice and symbols
 * as the game table, rendered once (no animation). The golden glow around them is CSS
 * (.dice-stack.has-3d-dice canvas in components/auth/layout.blade.php).
 */

const DIE_SIZE = 1;
const CAMERA_FOV = 24;
const CAMERA_ELEVATION = MathUtils.degToRad(34);
const CAMERA_AZIMUTH = MathUtils.degToRad(45);
/** Gold tint on the ivory, matching the game's result glow. */
const DICE_GOLD_TINT = 0.06;

/**
 * Where each die lies, in screen terms: `across` is left (−) / right (+), `toward` is far (−) / near (+).
 * `top`, `left` and `right` are the symbols on the three faces the camera sees.
 *
 * @type {{across: number, toward: number, yawDegrees: number, faces: {top: string, left: string, right: string}}[]}
 */
const DICE_LAYOUT = [
    { across: 0.8, toward: -0.75, yawDegrees: 10, faces: { top: 'chidi', left: 'eent', right: 'hukum' } },
    { across: -0.75, toward: 0.05, yawDegrees: -12, faces: { top: 'taj', left: 'hukum', right: 'lal-paan' } },
    { across: 0.45, toward: 0.85, yawDegrees: 22, faces: { top: 'lal-paan', left: 'flag', right: 'eent' } },
];

const SYMBOL_KEYS = ['chidi', 'taj', 'lal-paan', 'hukum', 'flag', 'eent'];

const createRenderer = (canvas) => {
    try {
        return new WebGLRenderer({ canvas, antialias: true, alpha: true });
    } catch {
        return null;
    }
};

const initAuthDice = (container) => {
    const canvas = container.querySelector('[data-dice-canvas]');
    const renderer = createRenderer(canvas);

    if (! renderer) {
        return;
    }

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

    /* Same warm lighting as the game table, with the gold rim light behind the dice. */
    scene.add(new HemisphereLight(0xffe9c4, 0x4a0a0b, 0.7));

    const keyLight = new DirectionalLight(0xfff4e0, 2.4);
    keyLight.position.set(1.5, 6, 4);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.set(1024, 1024);
    keyLight.shadow.radius = 4;
    Object.assign(keyLight.shadow.camera, { left: -3, right: 3, top: 3, bottom: -3, near: 1, far: 15 });
    scene.add(keyLight);

    const rimLight = new PointLight(0xf5c842, 14, 12, 1.6);
    rimLight.position.set(-2, 2.4, -2.4);
    scene.add(rimLight);

    const floor = new Mesh(new PlaneGeometry(10, 10), new ShadowMaterial({ opacity: 0.45 }));
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    scene.add(floor);

    const anisotropy = renderer.capabilities.getMaxAnisotropy();
    const materials = Object.fromEntries(SYMBOL_KEYS.map((key) => [key, new MeshPhysicalMaterial({
        map: createFaceTexture(key, anisotropy),
        roughness: 0.3,
        clearcoat: 1,
        clearcoatRoughness: 0.12,
        emissive: 0xffbf2e,
        emissiveIntensity: DICE_GOLD_TINT,
    })]));
    const dieGeometry = new RoundedBoxGeometry(DIE_SIZE, DIE_SIZE, DIE_SIZE, 6, 0.15);

    /* Screen right / towards the camera, as world directions on the floor. */
    const screenRight = new Vector3(Math.cos(CAMERA_AZIMUTH), 0, -Math.sin(CAMERA_AZIMUTH));
    const towardCamera = new Vector3(Math.sin(CAMERA_AZIMUTH), 0, Math.cos(CAMERA_AZIMUTH));

    DICE_LAYOUT.forEach(({ across, toward, yawDegrees, faces }) => {
        const hiddenKeys = SYMBOL_KEYS.filter((key) => ! Object.values(faces).includes(key));

        /* BoxGeometry face order: +X (seen on the right), −X, +Y (top), −Y, +Z (seen on the left), −Z. */
        const faceMaterials = [faces.right, hiddenKeys[0], faces.top, hiddenKeys[1], faces.left, hiddenKeys[2]]
            .map((key) => materials[key]);

        const die = new Mesh(dieGeometry, faceMaterials);
        die.castShadow = true;
        die.position.copy(screenRight.clone().multiplyScalar(across).addScaledVector(towardCamera, toward));
        die.position.y = DIE_SIZE / 2;
        die.rotation.y = MathUtils.degToRad(yawDegrees);
        scene.add(die);
    });

    const camera = new PerspectiveCamera(CAMERA_FOV, 1, 0.1, 50);
    const lookTarget = new Vector3(-0.15, 0.45, 0.2);
    /** Width × height of the floor area the camera keeps in view. */
    const requiredView = { width: 3.9, height: 2.5 };

    const render = () => {
        const { clientWidth: width, clientHeight: height } = canvas;

        if (width === 0 || height === 0) {
            return;
        }

        renderer.setSize(width, height, false);

        const halfFovTangent = Math.tan(MathUtils.degToRad(CAMERA_FOV / 2));
        const visibleHeight = Math.max(requiredView.height, requiredView.width / (width / height));
        const distance = visibleHeight / (2 * halfFovTangent);
        const flatDistance = Math.cos(CAMERA_ELEVATION) * distance;

        camera.aspect = width / height;
        camera.position.set(
            lookTarget.x + Math.sin(CAMERA_AZIMUTH) * flatDistance,
            lookTarget.y + Math.sin(CAMERA_ELEVATION) * distance,
            lookTarget.z + Math.cos(CAMERA_AZIMUTH) * flatDistance,
        );
        camera.lookAt(lookTarget);
        camera.updateProjectionMatrix();
        renderer.render(scene, camera);
    };

    /* Keep the flat SVG dice on screen until the 3D ones are ready, so the floor never shows up empty. */
    const reveal = () => {
        render();
        container.classList.add('has-3d-dice');
        new ResizeObserver(render).observe(canvas);
    };

    renderer.compileAsync(scene, camera).then(reveal, reveal);
};

const diceContainer = document.querySelector('[data-auth-dice]');

if (diceContainer) {
    initAuthDice(diceContainer);
}
