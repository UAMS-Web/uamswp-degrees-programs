The block is built to meet WCAG 2.1 AA in its own markup and styles. A page can still fail through the theme or the table's content (a vague description, a missing program page), so the content matters as much as the code.

## How it meets the criteria

| Area | What the block does |
| --- | --- |
| Structure (1.3.1) | The block is a `<section>` labeled by its heading, which is a Heading 2, as for every UAMS block; a hidden heading still labels it. The program list is a `<ul>` labeled by the heading. Each card or row has a real heading one level below the block heading, or below its group heading in the grouped list and A to Z index, whose groups are `<section>` elements labeled by their headings. Card facts are a `<dl>`. The table is a `<table>` with column headers and a row header per program, and keeps explicit table roles when it stacks on narrow screens. Checkbox groups are `<fieldset>` with a `<legend>`, and every control has a visible `<label>`. |
| Not by color or icon alone (1.4.1) | Delivery formats show an icon and their name. The college accent bar is decorative; the college is always named in text. |
| Contrast (1.4.3, 1.4.11) | Text: Cardinal #9D2235 is 8.0:1 on white, #212121 is 16.1:1, gray #5D5B5C is 6.6:1. Form control borders are #5D5B5C. The focus ring is #1A365C, 12.4:1. On a vivid background, the theme sets the heading, description and link to more in white. With **Band color**, every text and outline is white on the band: 4.58:1 on Teal and 4.60:1 on Orange are the lowest. With **Darker shade**, the panels are the band mixed with 28% black and the table headers with 45%; gray secondary text appears only on those, never on the band itself, where it would fall below 4.5:1 on Teal and Orange. With **White panel**, the values above hold. The block keeps its own form controls rather than the theme's, whose #A9A7A8 border is 2.4:1 on white. |
| Reflow and spacing (1.4.10, 1.4.12) | The grid drops to one column, with no horizontal scrolling at 320 CSS pixels. The table stacks when the block is narrower than 48em, whatever the window's width, each cell labeled by its column. Nothing clips when WCAG text spacing is applied. |
| Keyboard (2.1.1, 2.1.2, 2.4.3) | Each card's or row's name is a `<button>`. Jump links are ordinary links to each group's section. Each table column header is a `<button>` that sorts the table, and `aria-sort` on its header cell reports the order; the stacked table has no header row, so no hidden button takes focus. The details window is a native `<dialog>` opened with `showModal()`: focus moves to its title, Tab stays inside it, Escape closes it, and focus returns to the card that opened it. |
| Focus visible (2.4.7) | A 3px navy outline on the button and its card. |
| Link purpose (2.4.4), label in name (2.5.3) | Each program link names its program: "Visit the Nursing (BSN) program page". The link to more keeps its button text as its accessible name, and its link description is attached with `aria-describedby`, so speech input users can say the words they see. |
| Status messages (4.1.3) | The result count is a `role="status"` region, updated half a second after the visitor stops typing, so a screen reader is not flooded. Filtering never moves focus. |
| Motion | Nothing animates except a hover shadow, which `prefers-reduced-motion` turns off. |
| Without JavaScript | Every description and link is on its card, and the filter form stays hidden rather than showing controls that do nothing. |

It also supports Windows High Contrast (forced colors) and prints with every description shown.

## How it was checked

Against WordPress 7.2 with TablePress 3.5.1, a table imported from the Excel template, under Twenty Twenty-One (classic) and Twenty Twenty-Five (block) themes, in Chrome with Playwright:

- axe-core 4 with the WCAG 2.0, 2.1 and 2.2 A and AA rules plus best practices, on the block at rest, with the details window open, and with the script blocked: no violations.
- Scripted keyboard checks: search, filters, the empty state, opening and closing the window, the focus trap and focus return.
- Reflow at 320 pixels and the WCAG text-spacing override.

Against the UAMS 2020 theme's stylesheet (1.10.3), with the block between two theme Section blocks in the theme's default page markup: axe-core with the WCAG 2.0 and 2.1 A and AA rules on all five styles on all ten backgrounds, at rest and with the details window open, with no violations. A planted low-contrast line was reported on both a white and a red background, so the check can fail. With the panel styles, axe found no violations on all five styles on the seven vivid backgrounds with each of the three panel styles and with outlines off, at rest and with the details window open (225 runs), and a ratio check of every text element against its rendered background found none below AA among 3,770. A planted light gray line (#DDD) was reported on all 45 pages where it fails, those on Blue, Green, Teal and Orange (3.37 to 3.86:1), and passed where it is legible, on Red, Black and Eggplant. A second check found no white text on a light background among 3,101 text elements inside the white panel and the details window on the vivid backgrounds, and caught a planted one on every page. The Auto background came out gray between two white theme blocks.

Automated tools find only part of what WCAG asks. Before the block goes live, test it by hand with NVDA or JAWS and VoiceOver, and at 200 percent and 400 percent browser zoom, on the UAMS theme.
