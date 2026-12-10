#!/usr/bin/env python3
# Builds docs/excel/UAMS Filtered List Template.xlsx. Run from the repository root: python3 scripts/build-excel-template.py (needs openpyxl).
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.workbook.defined_name import DefinedName
from openpyxl.comments import Comment

F = Font(name="Arial", size=11)  # black, never bold: TablePress turns bold and color into HTML
HEAD_FILL = PatternFill("solid", fgColor="DCDADB")
wb = Workbook()
ws = wb.active
ws.title = "List"

cols = [
 ("Name", 34, "Required. The item's name, for example Nursing, Aspirin or Jane Smith. A subtitle goes in the next column."),
 ("Subtitle", 14, "Optional. Shown in parentheses after the name, for example BSN, PharmD or 81 mg."),
 ("Level", 20, "Optional filter. Pick from the list or type your own. For more than one, separate them with commas, for example Graduate, Certificate."),
 ("Group", 38, "Optional. The dropdown filter, for example a college, a drug class or a clinic. Pick from the list or type your own."),
 ("Subgroup", 30, "Optional. Shown on the card after the group, for example a department."),
 ("Format", 24, "Optional filter. Pick from the list. For more than one, separate them with commas, for example Online, Hybrid."),
 ("Location", 30, "Optional. Campus or city, for example Little Rock or Northwest Regional Campus. Separate several with commas."),
 ("Description", 70, "Shown in the details window. Start a new paragraph with Alt+Enter (Option+Command+Enter on Mac)."),
 ("Page URL", 44, "Full address of the item's own page, starting with https://"),
 ("Search Keywords", 30, "Optional. Extra words people might search for, separated by commas. Not displayed."),
]
for i, (name, width, note) in enumerate(cols, 1):
    c = ws.cell(row=1, column=i, value=name)
    c.font = F; c.fill = HEAD_FILL
    c.alignment = Alignment(vertical="center", wrap_text=True)
    ws.column_dimensions[c.column_letter].width = width

samples = [
 ("Medicine", "MD", "Professional", "College of Medicine", "", "On Campus", "Little Rock",
  "Sample row. Replace with the approved description.\nA second paragraph starts on a new line in the same cell.",
  "https://medicine.uams.edu/", "physician, medical school, doctor"),
 ("Nursing", "BSN", "Undergraduate", "College of Nursing", "", "On Campus", "Little Rock",
  "Sample row. Replace with the approved description.", "https://nursing.uams.edu/", "RN, registered nurse"),
 ("Nursing Practice", "DNP", "Graduate", "College of Nursing", "", "Online", "",
  "Sample row. Replace with the approved description.", "https://nursing.uams.edu/", "nurse practitioner, APRN"),
 ("Pharmacy", "PharmD", "Professional", "College of Pharmacy", "", "On Campus", "Little Rock",
  "Sample row. Replace with the approved description.", "https://pharmacy.uams.edu/", "pharmacist"),
 ("Physician Assistant Studies", "MPAS", "Graduate", "College of Health Professions", "Department of Physician Assistant Studies", "On Campus", "Little Rock",
  "Sample row. Replace with the approved description.", "https://healthprofessions.uams.edu/", "PA"),
 ("Public Health", "MPH", "Graduate", "Fay W. Boozman College of Public Health", "", "On Campus, Hybrid", "Little Rock",
  "Sample row. Replace with the approved description.", "https://publichealth.uams.edu/", "epidemiology, community health"),
]
for r, row in enumerate(samples, 2):
    for i, v in enumerate(row, 1):
        c = ws.cell(row=r, column=i, value=v if v != "" else None)
        c.font = F
        c.alignment = Alignment(vertical="top", wrap_text=(i == 8))
ws.freeze_panes = "B2"
ws.auto_filter.ref = f"A1:J{1+len(samples)}"

# Lists sheet
ls = wb.create_sheet("Lists")
levels = ["Undergraduate", "Graduate", "Professional", "Certificate"]
colleges = ["College of Medicine", "College of Nursing", "College of Pharmacy", "College of Health Professions",
            "Fay W. Boozman College of Public Health", "Graduate School"]
formats = ["On Campus", "Online", "Hybrid"]
for col, (title, vals) in enumerate([("Level", levels), ("Group", colleges), ("Format", formats)], 1):
    h = ls.cell(row=1, column=col, value=title); h.font = F; h.fill = HEAD_FILL
    for r, v in enumerate(vals, 2):
        ls.cell(row=r, column=col, value=v).font = F
ls.column_dimensions["A"].width = 18; ls.column_dimensions["B"].width = 40; ls.column_dimensions["C"].width = 14
wb.defined_names["Levels"] = DefinedName("Levels", attr_text="Lists!$A$2:$A$20")
wb.defined_names["Groups"] = DefinedName("Groups", attr_text="Lists!$B$2:$B$30")
wb.defined_names["Formats"] = DefinedName("Formats", attr_text="Lists!$C$2:$C$20")

dv_level = DataValidation(type="list", formula1="=Levels", allow_blank=True, errorStyle="information",
    showErrorMessage=True, errorTitle="Level", error="Not in the list. Multiple levels separated by commas are fine; press OK to keep it.")
dv_college = DataValidation(type="list", formula1="=Groups", allow_blank=True, errorStyle="information",
    showErrorMessage=True, errorTitle="Group", error="Not in the list. Add it to the Lists sheet, or press OK to keep it.")
dv_format = DataValidation(type="list", formula1="=Formats", allow_blank=True, errorStyle="information",
    showErrorMessage=True, errorTitle="Format", error="Not in the list. Multiple formats separated by commas are fine; press OK to keep it.")
for dv, rng in [(dv_level, "C2:C500"), (dv_college, "D2:D500"), (dv_format, "F2:F500")]:
    ws.add_data_validation(dv); dv.add(rng)

# Instructions
ins = wb.create_sheet("Instructions")
ins.column_dimensions["A"].width = 24; ins.column_dimensions["B"].width = 100
lines = [
 ("Filtered List template", ""),
 ("What this is", "One row per item on the List sheet: a program, a medication, a provider, an event. Import the file into TablePress, then show it with the UAMS Filtered List block. The sample rows are degree programs."),
 ("Before you import", "Delete or replace the six sample rows. They are placeholders and their details are not verified."),
 ("Which cells to edit", "The List sheet, from row 2 down, and the header row if you rename, add or remove columns. The block reads each column by its header, so columns can be reordered."),
 ("Required columns", "Name. Every other column is optional: delete the ones you do not need, and a blank cell simply is not shown."),
 ("Adding your own columns", "Add any column you collect, such as Pace, Strength or Length of the program. The block shows it, and offers it as a filter when its values are short and repeat. In the block settings, Columns sets what each column does."),
 ("Formatting", "Keep text plain: no bold, italics or font colors. TablePress turns those into HTML. Typing a URL is fine even if Excel turns it into a link."),
 ("Level", "For programs: Undergraduate, Graduate, Professional or Certificate. Rename the column for other lists, for example Type or Strength. For more than one, separate with commas."),
 ("Format", "On Campus, Online or Hybrid, or your own words such as In-person. For more than one, separate with commas."),
 ("Description", "Plain sentences. Start a new paragraph with Alt+Enter (Option+Command+Enter on Mac)."),
 ("Page URL", "The full https:// address of the item's page. Without it, the details window has no page link."),
 ("Importing", "Save with the List sheet selected. TablePress imports only the sheet that is open when the file was saved. In WordPress: TablePress > Import a Table, choose this file, then Add to new table (or Replace an existing table to update it)."),
 ("Hiding an item", "In TablePress, hide the row instead of deleting it. Hidden rows do not appear in the block."),
 ("Adding a group", "Add it to column B of the Lists sheet. The Group dropdown on the List sheet picks it up. Levels and formats work the same way in columns A and C."),
 ("Example row", "Name: Nursing | Subtitle: BSN | Level: Undergraduate | Group: College of Nursing | Format: On Campus | Page URL: https://nursing.uams.edu/"),
]
for r, (a, b) in enumerate(lines, 1):
    ca = ins.cell(row=r, column=1, value=a); cb = ins.cell(row=r, column=2, value=b)
    ca.font = Font(name="Arial", size=14 if r == 1 else 11, bold=True)
    cb.font = F; cb.alignment = Alignment(wrap_text=True, vertical="top"); ca.alignment = Alignment(vertical="top")

wb.active = 0
for s in wb.worksheets: s.sheet_view.tabSelected = (s.title == "List")
wb.save("docs/excel/UAMS Filtered List Template.xlsx")
print("ok")
