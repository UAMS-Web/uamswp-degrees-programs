The plugin needs TablePress. WordPress lists it as a required plugin and will not activate this one without it.

## Set it up

1. Fill in the [Excel template](The-Excel-template.md) and save it with the Programs sheet selected.
2. In WordPress, go to **TablePress > Import a Table**. Choose the file, choose **Add to new table**, and import. TablePress names the table after the file; rename it to something clear, such as "College of Nursing programs", on the table's Edit screen.
3. Edit the page, add the **Degrees and Programs** block, and choose the table and a display style in the placeholder.
4. In the block settings sidebar, set the **Heading**, its **Heading level**, and whether to **Show search and filters**.

The heading level should fit the page outline: if the block sits under an H2, use H3. Program names on the cards use the next level down.

## Update the programs

The block reads the table every time the page loads, so a change to the table shows on the page without editing the page.

- **Small changes:** edit the cells in TablePress.
- **Many changes:** update the spreadsheet, then import it with **Replace existing table** and choose the same table. The table ID stays the same, so the block keeps working.
- **Take a program down:** hide its row in TablePress.

## What visitors see

- A search box, a College dropdown, Program level and Format checkboxes, and a Reset filters button. Filters that would have only one choice are left out.
- A count of the programs shown, which screen readers announce as it changes.
- A card per program, in alphabetical order. Selecting a card opens a window with the program's details and a button to its page.

Without JavaScript, the filters are hidden and every card shows its description and link instead.

## What editors see that visitors do not

If the block cannot show programs, for example because TablePress is inactive, no table is chosen, or the table has no Program Name column, people who can edit the page see a yellow notice saying why. Visitors see nothing.
