#!/bin/zsh
set -eu
cd "${0:A:h}"
out="${1:-../../Appotree-Mac-1.3.1/Appotree.app}"
tmp=$(mktemp -d)
mkdir -p "$out/Contents/MacOS" "$out/Contents/Resources"
for arch in arm64 x86_64; do
  xcrun swiftc -module-cache-path "$tmp/cache" -target "$arch-apple-macos14.0" -O main.swift -o "$tmp/$arch"
done
xcrun lipo -create "$tmp/arm64" "$tmp/x86_64" -output "$out/Contents/MacOS/Appotree"
cp Info.plist "$out/Contents/"
cp Appotree.icns appotree.html ../COPYING.txt "$out/Contents/Resources/"
codesign --force --sign - "$out"
codesign --verify --strict --deep "$out"
"$out/Contents/MacOS/Appotree" --test-storage
