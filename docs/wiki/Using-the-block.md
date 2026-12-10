The plugin needs TablePress. WordPress lists it as a required plugin and will not activate this one without it.

## Set it up

1. Fill in the [Excel template](The-Excel-template.md), or use a college's own spreadsheet with one row per program and a header row, and save it with the sheet of programs selected.
2. In WordPress, go to **TablePress > Import a Table**. Choose the file, choose **Add to new table**, and import. TablePress names the table after the file; rename it to something clear, such as "College of Nursing programs", on the table's Edit screen.
3. Edit the page, add the **Degrees and Programs** block, and choose the table and a display style in the placeholder: cards with filters, a compact list, or a sortable table.
4. In the block settings sidebar, open **Columns** to check what each column does (see below).
5. Under **Heading and filters**, set the **Heading** and an optional **Description**, and choose whether to **Show search and filters**.
6. Under **Width**, choose a **Content width**. Under **Background**, choose a **Background color**. Under **Link to more**, add a button under the programs if the page needs one.

## How the block fits with the UAMS blocks

On a site running the UAMS 2020 theme, the block is a UAMS block like the others: a full-width band with a centered Heading 2, and room for a description under the heading and a button at the bottom. It uses the theme's own classes, so the theme sets its spacing and background, and the gap between it and the blocks next to it. Its background always runs the full width of the page, so the block has no alignment setting; the **Content width** setting decides how wide the content inside it gets.

- **Heading:** required, and always a Heading 2, as the [block hierarchy](https://communications.uams.edu/web/kb/block-hierarchy/) article asks of every UAMS block. Capitalize it as a composition title in AP style. Program names use Heading 3. **Hide heading** keeps the heading for screen readers and search engines but removes it from view; this is strongly discouraged, because the visible heading is where people scanning the page start. A block left with no heading gets "Programs", hidden from view.
- **Description:** optional, shown under the heading. Up to 518 characters, with 317 or fewer recommended, as for the Link List block.
- **Content width:** **Wide (1020px)**, the default, or **Content (630px)**: the theme's wide and content widths, the same two a Group block offers. The heading, description, filters, programs and button stop at that width, centered, while the background stays full width. Wide suits the cards and the sortable table; at Content the cards drop to one or two across and the sortable table usually scrolls sideways. On screens narrower than the chosen width, the content fills the screen. The widths come from the theme's `theme.json`, so the block follows the theme if they change; without one, the block uses 1020px and 630px.
- **Background color:** **White**, **Gray** or **Auto**, from the theme's colors. **Auto**, the default, alternates white and gray with the UAMS blocks next to it; see [Backgrounds of UAMS blocks](https://communications.uams.edu/web/kb/backgrounds-of-uams-blocks/). The theme's vivid colors are not offered; a block saved with one shows on Auto.
- **Link to more:** a button under the programs, such as a link to the full catalog, with an optional sentence above it. The button text is two to four words that say what to do. The link description tells screen reader users where the link goes, in addition to the button text; make it unique on the page.
- **HTML anchor:** under **Advanced**, gives the block an ID, so a link elsewhere can jump to it (`#programs`).
- **Marketing Landing Page template:** the block is allowed there, alongside the theme's own blocks.

Without the UAMS 2020 theme, the background colors do nothing, and the block keeps its own heading and button styles.

A block added before these settings keeps its heading level until it is edited. When its heading is not a Heading 2, the settings show a notice with a button to switch it.

## Columns

Every column in the table has a role. The block picks one for each column when the table is chosen, and **Columns** in the block settings lists every column with its role so an editor can change it.

| Role | What it does |
| --- | --- |
| Program name | The card title. One column needs this role. |
| Credential, after the name | Shown in parentheses after the name: Nursing (BSN). |
| College (dropdown filter) | Shown under the name, offered as a dropdown filter, and used for the card's accent color. |
| Department, after the college | Shown after the college. |
| Filter, and show on the card | A filter group built from the column's values, and a fact on the card. |
| Show on the card only | A fact on the card, with no filter. |
| Yes/no option in the shared group | Each yes/no column is one choice in a shared filter group. **Yes/no options group name** names the group (Format if blank). |
| Description | The text in the details window. |
| Program page link | The button in the details window. |
| Search keywords, not shown | Words the search box finds; never shown. |
| Do not use | The column is ignored. |

The roles the block picks:

- A header from the template keeps its meaning: Program Name is the name, Program Level and Format are filters, Location is shown on the card, and so on.
- A column with only yes and no values (Yes, Y, X, True, 1, No, N, False, 0, or blank) is a yes/no option.
- Any other column is a filter when its values are short (under 40 characters), hold no digits, number 12 or fewer, and repeat across programs. Otherwise it is shown on the card. So Pace (Full-time, Part-time) is a filter, and Length of the program (2 years, 18 months) is shown on the card.

A cell can hold several values separated by commas or semicolons, such as Online, Hybrid; each one is a separate filter choice. Within one filter group, checking more boxes shows more programs; choosing in another group narrows the list. A filter with more than eight choices is a dropdown instead of checkboxes. A filter with only one choice in the table is left out.

Only roles that were changed are saved with the block. A column added to the table later gets the role the block picks, until it is changed.

## Update the programs

The block reads the table every time the page loads, so a change to the table shows on the page without editing the page.

- **Small changes:** edit the cells in TablePress.
- **Many changes:** update the spreadsheet, then import it with **Replace existing table** and choose the same table. The table ID stays the same, so the block keeps working.
- **Take a program down:** hide its row in TablePress.

## What visitors see

- A search box, a College dropdown, a group of checkboxes (or a dropdown) for each filter column, and a Reset filters button. Filters that would have only one choice are left out.
- A count of the programs shown, which screen readers announce as it changes.
- The programs in alphabetical order, in the chosen style. In the cards and compact list, selecting a program opens a window with its details and a button to its page; in the table, the program name links to its page, and each column header sorts the table.

Without JavaScript, the filters are hidden and every card shows its description and link instead.

## What editors see that visitors do not

If the block cannot show programs, for example because TablePress is inactive, no table is chosen, or no column has the Program name role, people who can edit the page see a yellow notice saying why. Visitors see nothing.
