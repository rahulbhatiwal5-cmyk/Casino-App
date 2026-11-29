import { CanvasTexture, Euler, Quaternion, SRGBColorSpace } from 'three';

const TEXTURE_SIZE = 512;

/**
 * Rotation that turns each BoxGeometry face (material order +X, -X, +Y, -Y, +Z, -Z)
 * to face +Z with its symbol upright.
 */
export const FACE_TO_FRONT = [
    new Euler(0, -Math.PI / 2, 0),
    new Euler(0, Math.PI / 2, 0),
    new Euler(Math.PI / 2, 0, 0),
    new Euler(-Math.PI / 2, 0, 0),
    new Euler(0, 0, 0),
    new Euler(0, Math.PI, 0),
].map((euler) => new Quaternion().setFromEuler(euler));

/**
 * SVG path data drawn inside a 100×100 box.
 */
const PATHS = {
    heart: 'M50 88 C20 66 6 50 6 32 C6 18 17 8 30 8 C39 8 46 13 50 21 C54 13 61 8 70 8 C83 8 94 18 94 32 C94 50 80 66 50 88 Z',
    diamond: 'M50 4 C60 24 72 38 88 50 C72 62 60 76 50 96 C40 76 28 62 12 50 C28 38 40 24 50 4 Z',
    spade: 'M50 6 C40 22 8 38 8 60 C8 74 18 82 30 82 C38 82 44 78 47 72 C46 82 42 90 34 94 L66 94 C58 90 54 82 53 72 C56 78 62 82 70 82 C82 82 92 74 92 60 C92 38 60 22 50 6 Z',
    clubStem: 'M47 56 C46 76 42 88 32 94 L68 94 C58 88 54 76 53 56 Z',
    crown: 'M6 16 L19 32 L32 8 L45 32 L58 16 L53 42 H11 Z',
    flag: 'M12 7 C22 2 30 13 44 8 L44 28 C30 33 22 22 12 27 Z',
    flagHighlight: 'M12 7 C22 2 30 13 44 8 L44 13 C30 18 22 7 12 12 Z',
};

const verticalGradient = (context, stops) => {
    const gradient = context.createLinearGradient(0, 0, 0, 100);
    stops.forEach((color, index) => gradient.addColorStop(index / (stops.length - 1), color));

    return gradient;
};

const RED = (context) => verticalGradient(context, ['#ff5a61', '#e0262f', '#a3111a']);
const BLACK = (context) => verticalGradient(context, ['#4a4a4a', '#151515', '#000000']);
const GOLD = (context) => verticalGradient(context, ['#fff3a6', '#f5c842', '#b9780f']);

const drawClub = (context) => {
    context.fillStyle = BLACK(context);
    context.beginPath();
    [[50, 29, 19], [29, 57, 19], [71, 57, 19], [50, 50, 12]].forEach(([x, y, radius]) => {
        context.moveTo(x + radius, y);
        context.arc(x, y, radius, 0, Math.PI * 2);
    });
    context.fill();
    context.fill(new Path2D(PATHS.clubStem));
};

const drawCrown = (context) => {
    context.translate(50 - 32 * 1.3, 50 - 26 * 1.3);
    context.scale(1.3, 1.3);
    context.lineJoin = 'round';
    context.lineWidth = 2.2;
    context.strokeStyle = '#8a5a06';
    context.fillStyle = GOLD(context);

    const crown = new Path2D(PATHS.crown);
    context.fill(crown);
    context.stroke(crown);

    context.beginPath();
    context.roundRect(10, 41, 44, 7, 2);
    context.fill();
    context.stroke();

    [[6, 14, 4, '#f5c842'], [32, 6, 4, '#f5c842'], [58, 14, 4, '#f5c842'], [32, 30, 3.5, '#e0262f'], [20, 36, 2.5, '#2f7de0'], [44, 36, 2.5, '#2f7de0']]
        .forEach(([x, y, radius, color]) => {
            context.beginPath();
            context.arc(x, y, radius, 0, Math.PI * 2);
            context.fillStyle = color;
            context.fill();
            if (color === '#f5c842') {
                context.lineWidth = 1.5;
                context.stroke();
            }
        });
};

const drawFlag = (context) => {
    context.translate(50 - 26 * 1.65, 50 - 27 * 1.65);
    context.scale(1.65, 1.65);

    context.fillStyle = '#7a4a1c';
    context.beginPath();
    context.roundRect(8, 4, 4, 46, 2);
    context.fill();

    context.fillStyle = '#f5c842';
    context.beginPath();
    context.arc(10, 4, 3.5, 0, Math.PI * 2);
    context.fill();

    const flag = new Path2D(PATHS.flag);
    context.fillStyle = '#e3262f';
    context.fill(flag);
    context.lineWidth = 1.5;
    context.lineJoin = 'round';
    context.strokeStyle = '#9c1118';
    context.stroke(flag);

    context.globalAlpha = 0.6;
    context.fillStyle = '#ff5a5f';
    context.fill(new Path2D(PATHS.flagHighlight));
};

/**
 * Draws one symbol centred in a 100×100 box.
 *
 * @type {Record<string, (context: CanvasRenderingContext2D) => void>}
 */
const SYMBOL_PAINTERS = {
    'chidi': drawClub,
    'taj': drawCrown,
    'lal-paan': (context) => {
        context.fillStyle = RED(context);
        context.fill(new Path2D(PATHS.heart));
    },
    'hukum': (context) => {
        context.fillStyle = BLACK(context);
        context.fill(new Path2D(PATHS.spade));
    },
    'flag': drawFlag,
    'eent': (context) => {
        context.fillStyle = RED(context);
        context.fill(new Path2D(PATHS.diamond));
    },
};

const paintIvoryFace = (context) => {
    const half = TEXTURE_SIZE / 2;
    const ivory = context.createRadialGradient(half * 0.8, half * 0.7, 0, half, half, half * 1.45);
    ivory.addColorStop(0, '#ffffff');
    ivory.addColorStop(0.55, '#f7f0e4');
    ivory.addColorStop(1, '#d8c9b0');
    context.fillStyle = ivory;
    context.fillRect(0, 0, TEXTURE_SIZE, TEXTURE_SIZE);

    context.strokeStyle = 'rgba(185, 120, 15, .45)';
    context.lineWidth = 6;
    context.beginPath();
    context.roundRect(TEXTURE_SIZE * 0.1, TEXTURE_SIZE * 0.1, TEXTURE_SIZE * 0.8, TEXTURE_SIZE * 0.8, TEXTURE_SIZE * 0.08);
    context.stroke();
};

/**
 * Builds the texture for one die face showing the given Jhindi Mindi symbol.
 *
 * @param {string} symbolKey
 * @param {number} anisotropy
 * @returns {CanvasTexture}
 */
export const createFaceTexture = (symbolKey, anisotropy) => {
    const canvas = document.createElement('canvas');
    canvas.width = TEXTURE_SIZE;
    canvas.height = TEXTURE_SIZE;
    const context = canvas.getContext('2d');

    paintIvoryFace(context);

    context.save();
    context.translate(TEXTURE_SIZE * 0.2, TEXTURE_SIZE * 0.2);
    context.scale((TEXTURE_SIZE * 0.6) / 100, (TEXTURE_SIZE * 0.6) / 100);
    context.shadowColor = 'rgba(60, 20, 0, .35)';
    context.shadowBlur = 10;
    context.shadowOffsetY = 6;
    SYMBOL_PAINTERS[symbolKey](context);
    context.restore();

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    texture.anisotropy = anisotropy;

    return texture;
};
