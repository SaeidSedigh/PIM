
import os
import re
import argparse
from pathlib import Path

from reportlab.lib.pagesizes import A4
from reportlab.lib.units import mm
from reportlab.pdfgen import canvas
from reportlab.pdfbase.pdfmetrics import stringWidth


# ==========================================
# CONFIGURATION
# ==========================================

SOURCE_DIR = "src"
OUTPUT_PDF = "symfony_source.pdf"

FONT_NAME = "Courier"
FONT_SIZE = 6.5
LINE_HEIGHT = 8

PAGE_WIDTH, PAGE_HEIGHT = A4

MARGIN_LEFT = 12 * mm
MARGIN_RIGHT = 12 * mm
MARGIN_TOP = 15 * mm
MARGIN_BOTTOM = 12 * mm

# ==========================================
# PHP CODE MINIFIER
# ==========================================

def minify_php(code):
    """
    Removes PHP comments and unnecessary whitespace.
    Preserves strings, PHP syntax and line breaks where possible.

    This is a lexical minifier, not a PHP parser.
    """

    result = []
    i = 0
    length = len(code)

    state = "normal"
    quote = None
    pending_space = False

    while i < length:
        char = code[i]
        nxt = code[i + 1] if i + 1 < length else ""

        # Preserve strings
        if state == "string":
            result.append(char)

            if char == "\\" and i + 1 < length:
                i += 1
                result.append(code[i])

            elif char == quote:
                state = "normal"

            i += 1
            continue

        # Enter strings
        if state == "normal" and char in ("'", '"', '`'):
            if pending_space:
                if result and result[-1] not in " \n":
                    result.append(" ")
                pending_space = False

            result.append(char)
            quote = char
            state = "string"
            i += 1
            continue

        # PHP single-line comments
        if state == "normal" and (
            code.startswith("//", i)
            or char == "#"
        ):
            # Don't interpret PHP 8 attributes #[...] as comments
            if char == "#" and nxt == "[":
                result.append("#")
                i += 1
                continue

            while i < length and code[i] not in "\r\n":
                i += 1

            continue

        # PHP multiline comments
        if state == "normal" and code.startswith("/*", i):
            end = code.find("*/", i + 2)

            if end == -1:
                break

            comment = code[i:end + 2]

            # Preserve line count
            newlines = comment.count("\n")

            if newlines:
                result.append("\n" * newlines)

            i = end + 2
            continue

        # Normalize line endings
        if char == "\r":
            i += 1
            continue

        if char == "\n":
            while result and result[-1] == " ":
                result.pop()

            if not result or result[-1] != "\n":
                result.append("\n")

            pending_space = False
            i += 1
            continue

        # Remove unnecessary whitespace
        if char.isspace():
            pending_space = True
            i += 1
            continue

        # Preserve necessary separation between tokens
        if pending_space and result:
            previous = result[-1]

            if (
                previous.isalnum() or previous in "_$\\"
            ) and (
                char.isalnum() or char in "_$\\"
            ):
                result.append(" ")

        pending_space = False

        result.append(char)
        i += 1

    return "".join(result).strip()


# ==========================================
# DIRECTORY SCANNER
# ==========================================

def scan_php_files(root):
    files = []

    for current, directories, filenames in os.walk(root):
        directories.sort()
        filenames.sort()

        for filename in filenames:
            if filename.lower().endswith(".php"):
                files.append(
                    Path(current) / filename
                )

    return sorted(files)


# ==========================================
# DIRECTORY TREE
# ==========================================

def build_tree(root):
    root = Path(root)

    lines = [root.name + "/"]

    def walk(directory, prefix=""):
        entries = sorted(
            directory.iterdir(),
            key=lambda p: (p.is_file(), p.name.lower())
        )

        for index, entry in enumerate(entries):
            last = index == len(entries) - 1

            connector = "└── " if last else "├── "
            lines.append(
                prefix + connector + entry.name +
                ("/" if entry.is_dir() else "")
            )

            if entry.is_dir():
                extension = "    " if last else "│   "
                walk(entry, prefix + extension)

    walk(root)

    return lines


# ==========================================
# PDF TEXT WRITER
# ==========================================

class PDFWriter:

    def __init__(self, output):
        self.pdf = canvas.Canvas(
            output,
            pagesize=A4,
            pageCompression=1
        )

        self.pdf.setTitle("Symfony PHP Source Code")
        self.pdf.setAuthor("PHP Source Exporter")

        self.max_width = (
            PAGE_WIDTH - MARGIN_LEFT - MARGIN_RIGHT
        )

        self.y = PAGE_HEIGHT - MARGIN_TOP

    def new_page(self):
        self.pdf.showPage()
        self.y = PAGE_HEIGHT - MARGIN_TOP

    def write_line(self, text, font_size=FONT_SIZE):
        self.pdf.setFont("Courier", font_size)

        available_width = self.max_width

        # Wrap extremely long lines
        chunks = []
        current = ""

        for char in text:
            candidate = current + char

            if stringWidth(
                candidate, "Courier", font_size
            ) > available_width:
                chunks.append(current)
                current = char
            else:
                current = candidate

        if current or not chunks:
            chunks.append(current)

        for chunk in chunks:

            if self.y < MARGIN_BOTTOM:
                self.new_page()

            self.pdf.drawString(
                MARGIN_LEFT,
                self.y,
                chunk
            )

            self.y -= LINE_HEIGHT

    def write_tree(self, lines):
        self.write_line("PROJECT DIRECTORY TREE", 10)
        self.y -= 5

        for line in lines:
            self.write_line(line, 7)

        self.new_page()

    def write_php_file(self, file_path, root):
        relative_path = file_path.relative_to(root)

        # Every PHP file starts on a separate page
        self.new_page()

        self.pdf.setFont("Courier-Bold", 9)

        self.pdf.drawString(
            MARGIN_LEFT,
            PAGE_HEIGHT - MARGIN_TOP,
            f"FILE: {relative_path}"
        )

        self.y = PAGE_HEIGHT - MARGIN_TOP - 15

        # Separator
        self.write_line("-" * 90, 6)

        try:
            source = file_path.read_text(
                encoding="utf-8",
                errors="replace"
            )

            compact_code = minify_php(source)

            for line in compact_code.splitlines():
                self.write_line(line)

        except Exception as error:
            self.write_line(
                f"ERROR READING FILE: {error}"
            )

    def save(self):
        self.pdf.save()


# ==========================================
# MAIN
# ==========================================

def main():

    parser = argparse.ArgumentParser(
        description="Export Symfony PHP source files to PDF."
    )

    parser.add_argument(
        "--src",
        default=SOURCE_DIR,
        help="Source directory"
    )

    parser.add_argument(
        "--output",
        default=OUTPUT_PDF,
        help="Output PDF filename"
    )

    args = parser.parse_args()

    root = Path(args.src).resolve()

    if not root.exists() or not root.is_dir():
        raise SystemExit(
            f"Source directory does not exist: {root}"
        )

    print("[1/4] Scanning PHP files...")

    php_files = scan_php_files(root)

    print(f"Found {len(php_files)} PHP files.")

    print("[2/4] Building directory tree...")

    tree = build_tree(root)

    print("[3/4] Generating PDF...")

    writer = PDFWriter(args.output)

    # Directory tree at the beginning
    writer.write_tree(tree)

    # One separate starting page per PHP file
    for index, file_path in enumerate(php_files, 1):

        print(
            f"[{index}/{len(php_files)}] "
            f"Processing: {file_path.relative_to(root)}"
        )

        writer.write_php_file(file_path, root)

    print("[4/4] Saving PDF...")

    writer.save()

    size_mb = Path(args.output).stat().st_size / (
        1024 * 1024
    )

    print("\n================================")
    print("PDF GENERATED SUCCESSFULLY")
    print("================================")
    print(f"Files processed: {len(php_files)}")
    print(f"Output: {args.output}")
    print(f"Size: {size_mb:.2f} MB")


if __name__ == "__main__":
    main()
