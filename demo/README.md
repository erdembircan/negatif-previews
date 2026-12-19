# Sample photos

These photographs fill a site for previewing, so a pull request can be seen with content as well as empty. `pnpm start --demo` loads them into the local site, and the second button on a pull request's preview comment loads them into Playground.

They come from the [WordPress Photo Directory](https://wordpress.org/photos/), where every photo is released under [CC0](https://creativecommons.org/publicdomain/zero/1.0/): free to use for any purpose, with no credit required. The photographers are credited below all the same.

Each was resized to 1600 pixels on its long edge and saved as a JPEG at quality 80. The camera data is kept, because the theme shows it; the location data is removed.

## What's here

- `content.json` lists the series and, for each photograph, its file, title, alt text, place, how many days ago it was published, and its page in the directory.
- `photos/` holds the photographs.
- `populate.php` loads them into WordPress, with the classes in `inc/`. It runs once, as the administrator, on a site with Negatif Photos active and no photos yet.

Each series' frames fall in the order they were taken, read from the camera data. Two frames of _Edge of Town_ were published in the last month, so its contact sheet shows as updated.

## Credits

| Series         | Photographer                                                                     |
| -------------- | -------------------------------------------------------------------------------- |
| Begnas Morning | [appealdahal](https://wordpress.org/photos/author/appealdahal/)                  |
| Edge of Town   | [渡邉厚夫(たいちょ渡邉)](https://wordpress.org/photos/author/atsuo0475watanabe/) |
| Salt Air       | [CHiSA muroki](https://wordpress.org/photos/author/muroki/)                      |
