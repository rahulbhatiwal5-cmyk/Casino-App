import {
    BoxGeometry,
    CanvasTexture,
    Group,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    PlaneGeometry,
    SRGBColorSpace,
} from 'three';

const MAT_WIDTH = 5.6;
const MAT_DEPTH = 2.8;
const MAT_THICKNESS = 0.05;

const TEXTURE_WIDTH = 2048;
const TEXTURE_HEIGHT = Math.round(TEXTURE_WIDTH * (MAT_DEPTH / MAT_WIDTH));
const WEAVE_CELL_PX = 30;
const BORDER_PX = 64;

/** Half the mat's width in world units, used to frame the camera. */
export const PLATFORM_HALF_WIDTH = MAT_WIDTH / 2;

const STRAW_SHADES = ['#e2bf7a', '#d8b16a', '#cfa45c', '#e8c98a', '#d4aa63'];
const DYED_SHADE = '#8c1d16';

const pick = (shades) => shades[Math.floor(Math.random() * shades.length)];

/**
 * One straw strand segment. Horizontal strands are shaded top-to-bottom, vertical strands
 * left-to-right, and both ends are darkened where the strand dips under its neighbour.
 */
const paintStrand = (context, x, y, size, isHorizontal, color) => {
    const across = isHorizontal
        ? context.createLinearGradient(x, y, x, y + size)
        : context.createLinearGradient(x, y, x + size, y);
    across.addColorStop(0, 'rgba(70, 40, 10, .55)');
    across.addColorStop(0.18, color);
    across.addColorStop(0.5, color);
    across.addColorStop(0.82, color);
    across.addColorStop(1, 'rgba(70, 40, 10, .6)');

    context.fillStyle = color;
    context.fillRect(x, y, size, size);
    context.fillStyle = across;
    context.fillRect(x, y, size, size);

    context.strokeStyle = 'rgba(255, 245, 210, .18)';
    context.lineWidth = 1;
    context.beginPath();
    for (let fibre = 1; fibre <= 3; fibre++) {
        const offset = (size / 4) * fibre + (Math.random() - 0.5) * 2;
        if (isHorizontal) {
            context.moveTo(x, y + offset);
            context.lineTo(x + size, y + offset);
        } else {
            context.moveTo(x + offset, y);
            context.lineTo(x + offset, y + size);
        }
    }
    context.stroke();

    const along = isHorizontal
        ? context.createLinearGradient(x, y, x + size, y)
        : context.createLinearGradient(x, y, x, y + size);
    along.addColorStop(0, 'rgba(50, 25, 5, .35)');
    along.addColorStop(0.2, 'rgba(50, 25, 5, 0)');
    along.addColorStop(0.8, 'rgba(50, 25, 5, 0)');
    along.addColorStop(1, 'rgba(50, 25, 5, .35)');
    context.fillStyle = along;
    context.fillRect(x, y, size, size);
};

/**
 * 2/2 twill weave, which gives the diagonal pattern of a traditional chatai,
 * with a pair of dyed stripes running along each long edge.
 */
const paintWeave = (context) => {
    const columns = Math.ceil(TEXTURE_WIDTH / WEAVE_CELL_PX);
    const rows = Math.ceil(TEXTURE_HEIGHT / WEAVE_CELL_PX);
    const rowShades = Array.from({ length: rows }, () => pick(STRAW_SHADES));
    const columnShades = Array.from({ length: columns }, () => pick(STRAW_SHADES));
    const borderCells = Math.ceil(BORDER_PX / WEAVE_CELL_PX);
    const dyedRows = new Set([borderCells + 2, borderCells + 3, rows - borderCells - 4, rows - borderCells - 3]);

    for (let row = 0; row < rows; row++) {
        for (let column = 0; column < columns; column++) {
            const isHorizontal = (column + row) % 4 < 2;
            const color = isHorizontal
                ? (dyedRows.has(row) ? DYED_SHADE : rowShades[row])
                : columnShades[column];
            paintStrand(context, column * WEAVE_CELL_PX, row * WEAVE_CELL_PX, WEAVE_CELL_PX, isHorizontal, color);
        }
    }
};

/**
 * Maroon cloth binding around the edge with gold running stitches.
 */
const paintBorder = (context) => {
    const cloth = context.createLinearGradient(0, 0, 0, TEXTURE_HEIGHT);
    cloth.addColorStop(0, '#6e1410');
    cloth.addColorStop(0.5, '#8c1d16');
    cloth.addColorStop(1, '#5c0c10');

    context.fillStyle = cloth;
    context.beginPath();
    context.rect(0, 0, TEXTURE_WIDTH, TEXTURE_HEIGHT);
    context.rect(BORDER_PX, BORDER_PX, TEXTURE_WIDTH - BORDER_PX * 2, TEXTURE_HEIGHT - BORDER_PX * 2);
    context.fill('evenodd');

    context.strokeStyle = 'rgba(0, 0, 0, .45)';
    context.lineWidth = 6;
    context.strokeRect(BORDER_PX, BORDER_PX, TEXTURE_WIDTH - BORDER_PX * 2, TEXTURE_HEIGHT - BORDER_PX * 2);

    context.strokeStyle = '#f5c842';
    context.lineWidth = 4;
    context.setLineDash([18, 12]);
    [BORDER_PX * 0.3, BORDER_PX * 0.7].forEach((inset) => {
        context.strokeRect(inset, inset, TEXTURE_WIDTH - inset * 2, TEXTURE_HEIGHT - inset * 2);
    });
    context.setLineDash([]);
};

const createMatTexture = (anisotropy) => {
    const canvas = document.createElement('canvas');
    canvas.width = TEXTURE_WIDTH;
    canvas.height = TEXTURE_HEIGHT;
    const context = canvas.getContext('2d');

    paintWeave(context);
    paintBorder(context);

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    texture.anisotropy = anisotropy;

    return texture;
};

const createContactShadow = (y) => {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 256;
    const context = canvas.getContext('2d');
    const gradient = context.createRadialGradient(128, 128, 0, 128, 128, 128);
    gradient.addColorStop(0, 'rgba(0, 0, 0, .75)');
    gradient.addColorStop(0.65, 'rgba(0, 0, 0, .35)');
    gradient.addColorStop(1, 'rgba(0, 0, 0, 0)');
    context.fillStyle = gradient;
    context.fillRect(0, 0, 256, 256);

    const shadow = new Mesh(
        new PlaneGeometry(MAT_WIDTH * 1.25, MAT_DEPTH * 1.5),
        new MeshBasicMaterial({ map: new CanvasTexture(canvas), transparent: true, depthWrite: false }),
    );
    shadow.rotation.x = -Math.PI / 2;
    shadow.position.y = y;

    return shadow;
};

/**
 * Woven straw chatai the dice are thrown on: a thin mat whose top receives the dice shadows,
 * with a soft contact shadow underneath.
 *
 * @param {{ topY: number, anisotropy: number }} options
 * @returns {Group}
 */
export const createPlatform = ({ topY, anisotropy }) => {
    const platform = new Group();

    const weave = new MeshStandardMaterial({
        map: createMatTexture(anisotropy),
        roughness: 0.85,
    });
    const edge = new MeshStandardMaterial({ color: 0x6e1410, roughness: 0.9 });

    /* BoxGeometry material order: +X, -X, +Y (top), -Y, +Z, -Z. */
    const mat = new Mesh(new BoxGeometry(MAT_WIDTH, MAT_THICKNESS, MAT_DEPTH), [edge, edge, weave, edge, edge, edge]);
    mat.position.y = topY - MAT_THICKNESS / 2;
    mat.receiveShadow = true;
    platform.add(mat);

    platform.add(createContactShadow(topY - MAT_THICKNESS - 0.005));

    return platform;
};
