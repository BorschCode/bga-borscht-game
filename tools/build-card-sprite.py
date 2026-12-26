"""Cut the artwork of all 42 ingredients out of the supplied sheets into img/ingredient-cards.webp,
and the card back and category icons into their own files.

Usage: python3 tools/build-card-sprite.py   (needs Pillow)

The printed text on the sheets is English only and sometimes wrong (see docs/ingredient-cards.md), so only the
artwork is kept. The game writes names and values over it in HTML. Frames are in ingredient type order, 7 per row.
The numbers printed inside the artwork area sit under the cost, VP and category badges of the card.
"""
from pathlib import Path
from PIL import Image

IMG = Path(__file__).resolve().parent.parent / 'img'
FRAME = (176, 158)
COLUMNS = 7

base = Image.open(IMG / 'INGREDIENT-LIST.jpeg').convert('RGB')
unique = Image.open(IMG / 'INGREDIENT-LIST-UNIQUE.jpeg').convert('RGB')


def base_card(slot):
    """Artwork of a slot (from 0) of the base sheet."""
    x = 42 + 170.2 * (slot % 7)
    y = 73.5 + 202.8 * (slot // 7)
    return base.crop((round(x), round(y), round(x + 142), round(y + 125)))


def unique_card(slot, top, height=None):
    """Artwork of a slot (from 0) of the special and additional sheet. Tall art is padded with the card color."""
    left = 34 if slot < 7 else 31
    width = 161 if slot < 7 else 168
    x = round(left + 185.9 * (slot % 7))
    natural = round(width * FRAME[1] / FRAME[0])
    art = unique.crop((x, top, x + width, top + (height or natural)))
    if height is None:
        return art
    padded = Image.new('RGB', (round(height * FRAME[0] / FRAME[1]), height))
    margin = (padded.width - width) // 2
    padded.paste(art.crop((0, 0, 1, height)).resize((margin + 1, height)), (0, 0))
    padded.paste(art.crop((width - 1, 0, width, height)).resize((padded.width - margin - width + 1, height)), (margin + width - 1, 0))
    padded.paste(art, (margin, 0))
    return padded


def recipe_card(file, box):
    """Artwork of a small card printed on a recipe page. Low resolution, but the only source for two ingredients."""
    return Image.open(IMG / 'recipe' / file).convert('RGB').crop(box)


frames = [base_card(slot) for slot in range(21)]
frames[8], frames[9] = frames[9], frames[8]  # Pork and Bell Pepper are swapped on the sheet
frames.append(recipe_card('crimean-tatar-borscht.png', (193, 900, 256, 957)))  # Mutton on Bone
frames.append(recipe_card('green-borscht-with-chicken-broth.png', (818, 937, 885, 997)))  # Chicken
frames += [base_card(slot) for slot in range(21, 27)]
frames += [unique_card(slot, top) for slot, top in enumerate([110, 121, 112, 113, 113, 109, 116])]
frames += [unique_card(7, 488), unique_card(8, 492), unique_card(9, 494), unique_card(10, 472, 196), unique_card(11, 462, 212), unique_card(12, 478)]
assert len(frames) == 42

sheet = Image.new('RGB', (FRAME[0] * COLUMNS, FRAME[1] * (len(frames) // COLUMNS)))
for index, frame in enumerate(frames):
    sheet.paste(frame.resize(FRAME, Image.Resampling.LANCZOS), (index % COLUMNS * FRAME[0], index // COLUMNS * FRAME[1]))
sheet.save(IMG / 'ingredient-cards.webp', quality=88, method=6)

base.crop((1056, 625, 1214, 815)).save(IMG / 'card-back.webp', quality=88, method=6)

ICON = 48
icons = Image.new('RGB', (ICON * 4, ICON))
for index, (source, box) in enumerate([
    (base, (492, 168, 524, 200)),  # common
    (base, (320, 369, 354, 403)),  # rare
    (unique, (165, 322, 194, 353)),  # special
    (unique, (337, 678, 381, 722)),  # additional
]):
    icons.paste(source.crop(box).resize((ICON, ICON), Image.Resampling.LANCZOS), (index * ICON, 0))
icons.save(IMG / 'category-icons.webp', quality=90, method=6)
