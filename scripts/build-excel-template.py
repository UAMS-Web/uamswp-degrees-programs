#!/usr/bin/env python3
# Builds docs/excel/UAMS Degrees and Programs Template.xlsx. Run from the repository root: python3 scripts/build-excel-template.py (needs openpyxl).
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.workbook.defined_name import DefinedName
from openpyxl.comments import Comment

F = Font(name="Arial", size=11)  # black, never bold: TablePress turns bold and color into HTML
HEAD_FILL = PatternFill("solid", fgColor="DCDADB")
wb = Workbook()
ws = wb.active
ws.title = "Programs"

cols = [
 ("Program Name", 34, "Required. The program's name without the credential, for example Nursing or Pharmacy."),
 ("Credential", 14, "Abbreviation shown in parentheses after the name, for example BSN, PharmD, MPH, Certificate."),
 ("Program Level", 20, "Pick from the list. For more than one, type them separated by commas, for example Graduate, Certificate."),
 ("College", 38, "Pick from the list. Add colleges on the Lists sheet."),
 ("Department", 30, "Optional. Shown on the card under the college."),
 ("On Campus", 12, "Yes if the program is offered on campus. Leave blank otherwise."),
 ("Online", 12, "Yes if the program is offered fully online. Leave blank otherwise."),
 ("Hybrid", 12, "Yes if the program mixes online and on-campus work. Leave blank otherwise."),
 ("Location", 30, "Optional. Campus or city, for example Little Rock or Northwest Regional Campus. Separate several with commas."),
 ("Description", 70, "Shown in the program details window. Start a new paragraph with Alt+Enter (Option+Command+Enter on Mac)."),
 ("Program Page URL", 44, "Full address of the program's own page, starting with https://"),
 ("Search Keywords", 30, "Optional. Extra words people might search for, separated by commas. Not displayed."),
]
for i, (name, width, note) in enumerate(cols, 1):
    c = ws.cell(row=1, column=i, value=name)
    c.font = F; c.fill = HEAD_FILL
    c.alignment = Alignment(vertical="center", wrap_text=True)
    ws.column_dimensions[c.column_letter].width = width

samples = [
 ("Medicine", "MD", "Professional", "College of Medicine", "", "Yes", "", "", "Little Rock",
  "Sample row. Replace with the program's approved description.\nA second paragraph starts on a new line in the same cell.",
  "https://medicine.uams.edu/", "physician, medical school, doctor"),
 ("Nursing", "BSN", "Undergraduate", "College of Nursing", "", "Yes", "", "", "Little Rock",
  "Sample row. Replace with the program's approved description.", "https://nursing.uams.edu/", "RN, registered nurse"),
 ("Nursing Practice", "DNP", "Graduate", "College of Nursing", "", "", "Yes", "", "",
  "Sample row. Replace with the program's approved description.", "https://nursing.uams.edu/", "nurse practitioner, APRN"),
 ("Pharmacy", "PharmD", "Professional", "College of Pharmacy", "", "Yes", "", "", "Little Rock",
  "Sample row. Replace with the program's approved description.", "https://pharmacy.uams.edu/", "pharmacist"),
 ("Physician Assistant Studies", "MPAS", "Graduate", "College of Health Professions", "Department of Physician Assistant Studies", "Yes", "", "", "Little Rock",
  "Sample row. Replace with the program's approved description.", "https://healthprofessions.uams.edu/", "PA"),
 ("Public Health", "MPH", "Graduate", "Fay W. Boozman College of Public Health", "", "Yes", "", "Yes", "Little Rock",
  "Sample row. Replace with the program's approved description.", "https://publichealth.uams.edu/", "epidemiology, community health"),
]
for r, row in enumerate(samples, 2):
    for i, v in enumerate(row, 1):
        c = ws.cell(row=r, column=i, value=v if v != "" else None)
        c.font = F
        c.alignment = Alignment(vertical="top", wrap_text=(i == 10))
ws.freeze_panes = "B2"
ws.auto_filter.ref = f"A1:L{1+len(samples)}"

# Lists sheet
ls = wb.create_sheet("Lists")
levels = ["Undergraduate", "Graduate", "Professional", "Certificate"]
colleges = ["College of Medicine", "College of Nursing", "College of Pharmacy", "College of Health Professions",
            "Fay W. Boozman College of Public Health", "Graduate School"]
for col, (title, vals) in enumerate([("Program Level", levels), ("College", colleges), ("Yes", ["Yes"])], 1):
    h = ls.cell(row=1, column=col, value=title); h.font = F; h.fill = HEAD_FILL
    for r, v in enumerate(vals, 2):
        ls.cell(row=r, column=col, value=v).font = F
ls.column_dimensions["A"].width = 18; ls.column_dimensions["B"].width = 40; ls.column_dimensions["C"].width = 8
wb.defined_names["ProgramLevels"] = DefinedName("ProgramLevels", attr_text="Lists!$A$2:$A$20")
wb.defined_names["Colleges"] = DefinedName("Colleges", attr_text="Lists!$B$2:$B$30")
wb.defined_names["YesOnly"] = DefinedName("YesOnly", attr_text="Lists!$C$2")

dv_level = DataValidation(type="list", formula1="=ProgramLevels", allow_blank=True, errorStyle="information",
    showErrorMessage=True, errorTitle="Program Level", error="Not in the list. Multiple levels separated by commas are fine; press OK to keep it.")
dv_college = DataValidation(type="list", formula1="=Colleges", allow_blank=True, errorStyle="stop",
    showErrorMessage=True, errorTitle="College", error="Pick a college from the list, or add it to the Lists sheet first.")
dv_yes = DataValidation(type="list", formula1="=YesOnly", allow_blank=True, showErrorMessage=True,
    errorTitle="Yes or blank", error="Type Yes, or leave the cell blank.")
for dv, rng in [(dv_level, "C2:C500"), (dv_college, "D2:D500"), (dv_yes, "F2:H500")]:
    ws.add_data_validation(dv); dv.add(rng)

# Instructions
ins = wb.create_sheet("Instructions")
ins.column_dimensions["A"].width = 24; ins.column_dimensions["B"].width = 100
lines = [
 ("Degrees and Programs template", ""),
 ("What this is", "One row per program on the Programs sheet. Import the file into TablePress, then show it with the UAMS Degrees and Programs block."),
 ("Before you import", "Delete or replace the six sample rows. They are placeholders and their details are not verified."),
 ("Which cells to edit", "Only the Programs sheet, from row 2 down. Keep the header row exactly as it is; the block finds each column by its header name, so columns can be reordered but not renamed."),
 ("Required columns", "Program Name. Every other column is optional; a blank cell simply is not shown."),
 ("Formatting", "Keep text plain: no bold, italics or font colors. TablePress turns those into HTML. Typing a URL is fine even if Excel turns it into a link."),
 ("Program Level", "Undergraduate, Graduate, Professional or Certificate. For more than one, separate with commas."),
 ("Format columns", "Type Yes in On Campus, Online and Hybrid for each way the program is offered. At least one is recommended."),
 ("Description", "Plain sentences. Start a new paragraph with Alt+Enter (Option+Command+Enter on Mac)."),
 ("Program Page URL", "The full https:// address of the program's page. Without it, the details window has no program page link."),
 ("Importing", "Save with the Programs sheet selected. TablePress imports only the sheet that is open when the file was saved. In WordPress: TablePress > Import a Table, choose this file, then Add to new table (or Replace an existing table to update it)."),
 ("Hiding a program", "In TablePress, hide the row instead of deleting it. Hidden rows do not appear in the block."),
 ("Adding a college", "Add it to column B of the Lists sheet. The College dropdown on the Programs sheet picks it up."),
 ("Example row", "Program Name: Nursing | Credential: BSN | Program Level: Undergraduate | College: College of Nursing | On Campus: Yes | Program Page URL: https://nursing.uams.edu/"),
]
for r, (a, b) in enumerate(lines, 1):
    ca = ins.cell(row=r, column=1, value=a); cb = ins.cell(row=r, column=2, value=b)
    ca.font = Font(name="Arial", size=14 if r == 1 else 11, bold=True)
    cb.font = F; cb.alignment = Alignment(wrap_text=True, vertical="top"); ca.alignment = Alignment(vertical="top")

wb.active = 0
for s in wb.worksheets: s.sheet_view.tabSelected = (s.title == "Programs")
wb.save("docs/excel/UAMS Degrees and Programs Template.xlsx")
print("ok")
