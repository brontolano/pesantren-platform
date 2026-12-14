"""Validate the transparent frame assets used by the central Khadim animation."""

from __future__ import annotations

import json
import struct
import sys
import zlib
from pathlib import Path


ROOT = Path(__file__).resolve().parents[1] / "public" / "assets" / "brand"
MANIFEST = ROOT / "khadim-actions-frames.json"
FRAME_SIZE = (312, 312)
# A few walk poses intentionally reach seven pixels from the top while still
# remaining completely inside the 312px canvas.  The validator catches actual
# edge clipping without rejecting those valid poses.
MIN_EDGE_PADDING = 4


def read_png(
    path: Path,
) -> tuple[int, int, int, tuple[int, int, int, int] | None, int, int]:
    data = path.read_bytes()
    if data[:8] != b"\x89PNG\r\n\x1a\n":
        raise AssertionError(f"{path.name}: bukan PNG")

    cursor = 8
    idat = bytearray()
    width = height = bit_depth = color_type = interlace = None
    while cursor < len(data):
        length = struct.unpack(">I", data[cursor : cursor + 4])[0]
        chunk_type = data[cursor + 4 : cursor + 8]
        chunk = data[cursor + 8 : cursor + 8 + length]
        cursor += length + 12
        if chunk_type == b"IHDR":
            width, height, bit_depth, color_type, _, _, interlace = struct.unpack(
                ">IIBBBBB", chunk
            )
        elif chunk_type == b"IDAT":
            idat.extend(chunk)
        elif chunk_type == b"IEND":
            break

    if bit_depth != 8 or interlace != 0 or color_type not in {0, 2, 4, 6}:
        raise AssertionError(f"{path.name}: format PNG tidak didukung")

    channels = {0: 1, 2: 3, 4: 2, 6: 4}[color_type]
    stride = width * channels
    raw = zlib.decompress(bytes(idat))
    previous = bytearray(stride)
    visible: list[tuple[int, int]] = []
    visible_count = 0
    low_alpha_pixels = 0
    transparent_color_pixels = 0
    offset = 0

    for y in range(height):
        filter_type = raw[offset]
        offset += 1
        row = bytearray(raw[offset : offset + stride])
        offset += stride
        for index in range(stride):
            left = row[index - channels] if index >= channels else 0
            above = previous[index]
            upper_left = previous[index - channels] if index >= channels else 0
            if filter_type == 1:
                row[index] = (row[index] + left) & 255
            elif filter_type == 2:
                row[index] = (row[index] + above) & 255
            elif filter_type == 3:
                row[index] = (row[index] + ((left + above) // 2)) & 255
            elif filter_type == 4:
                predictor = left + above - upper_left
                left_distance = abs(predictor - left)
                above_distance = abs(predictor - above)
                upper_left_distance = abs(predictor - upper_left)
                nearest = (
                    left
                    if left_distance <= above_distance and left_distance <= upper_left_distance
                    else above if above_distance <= upper_left_distance else upper_left
                )
                row[index] = (row[index] + nearest) & 255
            elif filter_type != 0:
                raise AssertionError(f"{path.name}: filter PNG {filter_type} tidak didukung")

        for x in range(width):
            base = x * channels
            if color_type == 6:
                alpha = row[base + 3]
                if 0 < alpha < 16:
                    low_alpha_pixels += 1
                if alpha == 0 and tuple(row[base : base + 3]) != (0, 0, 0):
                    transparent_color_pixels += 1
                is_visible = alpha > 8
            elif color_type == 4:
                is_visible = row[base + 1] > 8
            elif color_type == 2:
                is_visible = tuple(row[base : base + 3]) != (255, 255, 255)
            else:
                is_visible = row[base] < 250
            if is_visible:
                visible.append((x, y))
                visible_count += 1
        previous = row

    bbox = None
    if visible:
        bbox = (
            min(x for x, _ in visible),
            min(y for _, y in visible),
            max(x for x, _ in visible) + 1,
            max(y for _, y in visible) + 1,
        )
    return width, height, color_type, bbox, visible_count, low_alpha_pixels, transparent_color_pixels


def main() -> int:
    manifest = json.loads(MANIFEST.read_text(encoding="utf-8"))
    failures: list[str] = []
    checked: list[str] = []

    if (manifest.get("w"), manifest.get("h")) != FRAME_SIZE:
        failures.append("kanvas Lottie bukan 312x312")

    for asset in manifest.get("assets", []):
        name = asset.get("p")
        if not name or not (name.startswith("khadim-walk-frame-") or name.startswith("khadim-wave-stable-frame-")):
            continue
        path = ROOT / name
        checked.append(name)
        if not path.is_file():
            failures.append(f"{name}: file tidak ditemukan")
            continue
        try:
            width, height, _, bbox, _, low_alpha_pixels, transparent_color_pixels = read_png(path)
        except (AssertionError, ValueError, zlib.error) as error:
            failures.append(str(error))
            continue
        if (width, height) != FRAME_SIZE:
            failures.append(f"{name}: ukuran {width}x{height}, seharusnya 312x312")
        if bbox is None:
            failures.append(f"{name}: frame kosong")
            continue
        if low_alpha_pixels:
            failures.append(f"{name}: masih memiliki {low_alpha_pixels} piksel halo transparan")
        if transparent_color_pixels:
            failures.append(f"{name}: masih memiliki {transparent_color_pixels} piksel RGB pada alpha 0")
        left, top, right, bottom = bbox
        padding = (left, top, width - right, height - bottom)
        if min(padding) < MIN_EDGE_PADDING:
            failures.append(f"{name}: karakter terlalu dekat tepi {padding}")

    if len(checked) != 40:
        failures.append(f"manifest memuat {len(checked)} frame aktif, seharusnya 40")

    action_asset = next(
        (asset for asset in manifest.get("assets", []) if asset.get("id") == "actions"),
        None,
    )
    if not action_asset or not action_asset.get("p"):
        failures.append("atlas actions tidak terdaftar")
    else:
        action_path = ROOT / action_asset["p"]
        if not action_path.is_file():
            failures.append(f"{action_asset['p']}: atlas actions tidak ditemukan")
        else:
            try:
                width, height, color_type, bbox, visible_count, low_alpha_pixels, transparent_color_pixels = read_png(action_path)
            except (AssertionError, ValueError, zlib.error) as error:
                failures.append(str(error))
            else:
                if (width, height) != (1254, 1254):
                    failures.append(f"{action_asset['p']}: ukuran atlas {width}x{height}, seharusnya 1254x1254")
                if color_type != 6:
                    failures.append(f"{action_asset['p']}: atlas harus RGBA transparan")
                if bbox is None or visible_count >= width * height * 0.8:
                    failures.append(f"{action_asset['p']}: background atlas tidak transparan")
                if low_alpha_pixels:
                    failures.append(
                        f"{action_asset['p']}: masih memiliki {low_alpha_pixels} piksel halo transparan"
                    )
                if transparent_color_pixels:
                    failures.append(
                        f"{action_asset['p']}: masih memiliki {transparent_color_pixels} piksel RGB pada alpha 0"
                    )

    if failures:
        print("\n".join(f"FAIL: {failure}" for failure in failures))
        return 1

    print(f"OK: {len(checked)} frame aktif + atlas actions tervalidasi, semua transparan dan tidak terpotong")
    return 0


if __name__ == "__main__":
    sys.exit(main())
