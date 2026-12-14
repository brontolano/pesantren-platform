#!/usr/bin/env python3
"""Build the 4x4 clean action atlas used by the Lottie manifest."""

from __future__ import annotations

import argparse
import importlib.util
from pathlib import Path


def load_cleaner():
    path = Path(__file__).with_name("clean_khadim_frame_edges.py")
    spec = importlib.util.spec_from_file_location("clean_khadim_frame_edges", path)
    if spec is None or spec.loader is None:
        raise RuntimeError("modul cleaner tidak dapat dimuat")
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--brand-dir", type=Path, required=True)
    parser.add_argument("--output", type=Path, required=True)
    args = parser.parse_args()
    png = load_cleaner()

    cell = 312
    canvas = 1254
    sheet = bytearray(canvas * canvas * 4)
    positions = [1, 315, 628, 942]
    rows = [
        [f"khadim-wave-stable-frame-{index:02d}-clean.png" for index in range(1, 5)],
        [f"khadim-walk-frame-{index:02d}-clean.png" for index in range(1, 5)],
        [f"khadim-wave-stable-frame-{index:02d}-clean.png" for index in range(5, 9)],
        [f"khadim-wave-stable-frame-{index:02d}-clean.png" for index in range(9, 13)],
    ]

    for row, names in enumerate(rows):
        for column, name in enumerate(names):
            width, height, pixels = png.read_png(args.brand_dir / name)
            if (width, height) != (cell, cell):
                raise ValueError(f"ukuran frame tidak sesuai: {name} ({width}x{height})")
            left = positions[column]
            top = positions[row]
            for y in range(cell):
                source_start = y * cell * 4
                target_start = ((top + y) * canvas + left) * 4
                sheet[target_start : target_start + cell * 4] = pixels[
                    source_start : source_start + cell * 4
                ]

    png.write_png(args.output, canvas, canvas, sheet)
    print(f"OK: atlas action bersih dibuat di {args.output}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
