=== Negatif Photos ===
Contributors: erdembircan
Tags: photography, portfolio, block editor
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Photographs and series for the Negatif theme.

== Description ==

Negatif Photos is the companion plugin of the Negatif block theme. It adds photographs to a site, each one filed under a series and edited as a single print in the block editor.

* **Photos** are their own post type. Each holds one photograph, with a title, alt text that becomes the image's alternative text (the title stands in while it is empty) and the place it was taken, picked from the places used before or added on the spot. A photo needs only its photograph to be published.
* **Series** group photographs. A photograph's frame number is its place in its series, in the order the pictures were taken.
* **Places** are kept as a list to pick from while editing, managed under Photos → Places. They have no pages of their own.
* **Camera data** (camera, lens, aperture, shutter speed, ISO and the date taken) is read from the file when it is uploaded, from JPEG, PNG, WebP and AVIF files alike. Nobody types it.
* **The editor** is WordPress's own, with one locked Photo block for the photograph and the photo's details in the sidebar.

The Negatif theme works without this plugin. The plugin keeps the photographs and series, and the theme only presents them, so the content stays when the site changes theme. On another theme, a photo shows as its photograph with its details underneath.

== Source code ==

The editor scripts in `build/` are compiled from the TypeScript in `src/`, which ships with the plugin. They are built with esbuild by the `pnpm build` command of the plugin's development repository.

== Changelog ==

= 1.0.0 =
* Photos and series, each photo with alt text and a place picked from the places used before. A photo needs only its photograph to be published; the rest is optional.
* Camera data read from JPEG, PNG, WebP and AVIF files, lens included.
* The photo editor: one locked Photo block, with the photo's details in the sidebar. A photo always uses the theme's template for photos, so the editor offers no other.
* Every series gets a number of its own, once and for good, which the theme uses to give each contact sheet marks of its own.
* A password-protected photo keeps its photograph and details private until the visitor enters the password.
* Every series offered to the theme as a contact sheet: its photographs in frame order, its years, when its last frame was taken and how many photos it gained in the last 30 days.

== Copyright ==

Negatif Photos WordPress Plugin, Copyright 2026 Erdem Bircan
Negatif Photos is distributed under the terms of the GNU GPL.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
