The Excel file `UAMS Degrees and Programs Template.xlsx` is the source for the block. One row on its **Programs** sheet is one program. Import the file into TablePress, and the block reads that table.

## The sheets

- **Programs**: the data. Row 1 is the header; programs start on row 2. This is the only sheet TablePress imports.
- **Lists**: the choices behind the Program Level, College and Format dropdowns. Add a college here and the dropdown offers it.
- **Instructions**: a short version of this page for the people filling in the sheet.

## The columns

The block reads each column by its header text, not its position, so columns can be reordered. Header matching ignores case, spaces and punctuation, so `Program Name`, `program name` and `PROGRAM-NAME` all work. The columns below get their roles from their headers; any other column a college adds also shows, as described under [Columns](Using-the-block.md#columns), and **Columns** in the block settings changes what any column does.

| Column | Required | What it takes | Where it shows |
| --- | --- | --- | --- |
| Program Name | Yes | The program's name without its credential: `Nursing`. | Card title and details window title. A row without one is skipped. |
| Credential | No | The abbreviation: `BSN`, `PharmD`, `MPH`, `Certificate`. | In parentheses after the name: `Nursing (BSN)`. |
| Program Level | No | `Undergraduate`, `Graduate`, `Professional` or `Certificate`. Several are separated by commas. Other values are allowed and are listed after these four. | The card's Program Level, and its filter. |
| College | No | One college from the list. | Under the card title, the College filter, and the card's accent color. |
| Department | No | Free text. | Under the college, in gray. |
| Format | No | `On Campus`, `Online`, `Hybrid`, or other words such as `In-person`. Several are separated by commas. | The card's Format, with an icon for On Campus, In-person, Online and Hybrid, and the Format filter. |
| Location | No | Campuses or cities, separated by commas. | The card's Location. Also searchable. |
| Description | No | Sentences. A line break inside the cell (Alt+Enter, or Option+Command+Enter on a Mac) starts a new paragraph. | The details window. |
| Program Page URL | No | The full `https://` address, or a site-relative path such as `/academics/nursing/`. Other addresses are dropped. | The "Visit the ... program page" button in the details window. |
| Search Keywords | No | Extra words people may search for, separated by commas. | Nowhere. They only make the search box find the program. |

Tables imported from the first version of the template, with three yes/no columns named On Campus, Online and Hybrid, keep working: each yes/no column is a choice in one Format filter.

## How TablePress reads the file

- **Only the sheet that was open when the file was saved is imported.** Save with the Programs sheet selected.
- **Formatting becomes HTML.** Bold, italics, underline and font colors turn into tags in the cell. The block strips tags from every field except Description, so keep cells plain. The header row is plain for the same reason.
- **Typed URLs are fine.** Excel turns a typed address into a link, and TablePress imports it as an `<a>` tag. The block takes the address out of the link.
- **Hidden rows stay hidden.** Hiding a row in TablePress removes that program from the block without deleting it.

## The sample rows

The six rows in the file show the expected format. Their descriptions are placeholders and their details are not verified. Replace them before the table goes on a live page.
