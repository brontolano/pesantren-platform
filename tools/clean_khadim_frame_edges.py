#!/usr/bin/env python3
"""Clean transparent edge artifacts from Khadim RGBA PNG animation frames.

The source frames contain near-transparent red/yellow pixels left by the old
background-removal pass. This keeps the original RGB artwork and pose intact,
but removes near-transparent fringe and tiny disconnected speckles.
"""

from __future__ import annotations

import argparse
import struct
import zlib
from collections import deque
from pathlib import Path


def read_png(path: Path) -> tuple[int, int, bytearray]:
    data = path.read_bytes()
    if data[:8] != b"\x89PNG\r\n\x1a\n":
        raise ValueError(f"bukan PNG: {path}")

    position = 8
    idat: list[bytes] = []
    width = height = color_type = None
    while position < len(data):
        length = struct.unpack(">I", data[position : position + 4])[0]
        chunk_type = data[position + 4 : position + 8]
        payload = data[position + 8 : position + 8 + length]
        position += length + 12
        if chunk_type == b"IHDR":
            width, height, bit_depth, color_type, compression, filtering, interlace = struct.unpack(
                ">IIBBBBB", payload
            )
            if bit_depth != 8 or color_type != 6 or compression or filtering or interlace:
                raise ValueError(f"format PNG tidak didukung: {path}")
        elif chunk_type == b"IDAT":
            idat.append(payload)
        elif chunk_type == b"IEND":
            break

    if width is None or height is None:
        raise ValueError(f"IHDR tidak ditemukan: {path}")

    raw = zlib.decompress(b"".join(idat))
    stride = width * 4
    rows: list[bytearray] = []
    previous = bytearray(stride)
    offset = 0
    for _ in range(height):
        filter_type = raw[offset]
        offset += 1
        current = bytearray(raw[offset : offset + stride])
        offset += stride
        for index in range(stride):
            left = current[index - 4] if index >= 4 else 0
            above = previous[index]
            upper_left = previous[index - 4] if index >= 4 else 0
            if filter_type == 1:
                current[index] = (current[index] + left) & 255
            elif filter_type == 2:
                current[index] = (current[index] + above) & 255
            elif filter_type == 3:
                current[index] = (current[index] + ((left + above) // 2)) & 255
            elif filter_type == 4:
                estimate = left + above - upper_left
                distance_left = abs(estimate - left)
                distance_above = abs(estimate - above)
                distance_upper_left = abs(estimate - upper_left)
                predictor = (
                    left
                    if distance_left <= distance_above and distance_left <= distance_upper_left
                    else above
                    if distance_above <= distance_upper_left
                    else upper_left
                )
                current[index] = (current[index] + predictor) & 255
            elif filter_type != 0:
                raise ValueError(f"filter PNG tidak didukung: {filter_type}")
        rows.append(current)
        previous = current

    return width, height, bytearray(b"".join(rows))


def chunk(chunk_type: bytes, payload: bytes) -> bytes:
    return (
        struct.pack(">I", len(payload))
        + chunk_type
        + payload
        + struct.pack(">I", zlib.crc32(chunk_type + payload) & 0xFFFFFFFF)
    )


def write_png(path: Path, width: int, height: int, pixels: bytearray) -> None:
    rows = bytearray()
    stride = width * 4
    for y in range(height):
        rows.append(0)
        rows.extend(pixels[y * stride : (y + 1) * stride])
    payload = b"\x89PNG\r\n\x1a\n"
    payload += chunk(b"IHDR", struct.pack(">IIBBBBB", width, height, 8, 6, 0, 0, 0))
    payload += chunk(b"IDAT", zlib.compress(bytes(rows), 9))
    payload += chunk(b"IEND", b"")
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_bytes(payload)


def clean_frame(width: int, height: int, pixels: bytearray) -> tuple[int, int]:
    """Return (removed_pixels, removed_components) while preserving artwork."""
    alpha_floor = 16
    component_floor = 32
    opaque = bytearray(width * height)
    for index in range(width * height):
        opaque[index] = 1 if pixels[index * 4 + 3] >= alpha_floor else 0

    visited = bytearray(width * height)
    removed_components = 0
    removed_pixels = 0
    for start in range(width * height):
        if not opaque[start] or visited[start]:
            continue
        queue: deque[int] = deque([start])
        visited[start] = 1
        component: list[int] = []
        while queue:
            current = queue.popleft()
            component.append(current)
            x = current % width
            y = current // width
            for next_y in range(max(0, y - 1), min(height, y + 2)):
                for next_x in range(max(0, x - 1), min(width, x + 2)):
                    next_index = next_y * width + next_x
                    if opaque[next_index] and not visited[next_index]:
                        visited[next_index] = 1
                        queue.append(next_index)
        if len(component) < component_floor:
            removed_components += 1
            for pixel_index in component:
                color_index = pixel_index * 4
                alpha_index = pixel_index * 4 + 3
                pixels[color_index : color_index + 3] = b"\x00\x00\x00"
                pixels[alpha_index] = 0
                removed_pixels += 1

    for index in range(width * height):
        alpha_index = index * 4 + 3
        if 0 < pixels[alpha_index] < alpha_floor:
            pixels[index * 4 : index * 4 + 3] = b"\x00\x00\x00"
            pixels[alpha_index] = 0
            removed_pixels += 1
        elif pixels[alpha_index] == 0:
            # RGB pada piksel transparan tetap dapat bocor saat texture
            # diinterpolasi oleh browser atau previewer non-premultiplied.
            pixels[index * 4 : index * 4 + 3] = b"\x00\x00\x00"

    return removed_pixels, removed_components


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("inputs", nargs="+", type=Path)
    parser.add_argument("--output-dir", required=True, type=Path)
    parser.add_argument("--suffix", default="-clean")
    args = parser.parse_args()

    total_pixels = total_components = 0
    for source in args.inputs:
        width, height, pixels = read_png(source)
        removed_pixels, removed_components = clean_frame(width, height, pixels)
        target = args.output_dir / f"{source.stem}{args.suffix}.png"
        write_png(target, width, height, pixels)
        total_pixels += removed_pixels
        total_components += removed_components
        print(f"{source.name} -> {target.name}: {removed_pixels} piksel, {removed_components} komponen")

    print(f"TOTAL: {total_pixels} piksel dan {total_components} komponen kecil dibersihkan")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
