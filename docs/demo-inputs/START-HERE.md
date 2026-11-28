# Credit Transfer portal demonstration

Open the [local portal](http://127.0.0.1:8765/login). The new programme is **DCS9**, a fictional Bachelor of Computer Science (Honours) with **120 credits, 39 modules and nine semesters** in each published intake template. January and September enter Intake A. May enters Intake B. The templates have different early-semester placements and calendars for the 2027 and 2028 entry cohorts. These are demonstration records and dates.

## Sign in locally

The password for these fictional accounts is `DemoPortal!2026`.

- Administration Officer — `demo.officer@example.test`
- Programme Director — `demo.pd@example.test`
- Dean — `demo.dean@example.test`
- System Administrator — `demo.admin@example.test`
- Standard-route student Isaac Lee — `degree.standard@example.test`
- Credit-transfer student Avery Tan — `degree.transfer@example.test`

Use separate browser profiles for simultaneous sign-ins or sign out between roles.

## 1. Intake, uploads and assignment

1. As the Administration Officer, open [Nadia Lim, CT-2027-D901](http://127.0.0.1:8765/intake-cases/137). This case starts with an empty document checklist.
2. Upload files **01–05** using the matching document types. File 01 is the checklist, 02 is the application for admission, 03 is the credit transfer form, 04 is the official transcript, and 05 is the syllabus. Open the PDF previews and verify the files. Use the current document version if you replace one.
3. Assign the case to **Dr Adrian Lim**. The assignment is stored in the portal. Local mail capture is enabled, and assignment delivery depends on the local test inbox running. If delivery fails, the case stays assigned and the Officer can retry delivery.
4. To demonstrate a registration-ready case without completing a fresh review, open [Kavya Raman, CT-2027-D910](http://127.0.0.1:8765/intake-cases/146). The reviewed plan version is available. To activate this fictional student, download her reviewed plan from the version section, attach it, enter student ID `D27910` and payment reference `PAY-DEMO-D27910`, and confirm registration and payment. This advances the case. [Daniel Goh, CT-2027-D911](http://127.0.0.1:8765/case-planning/147/review) already starts at the next step, ready for the Dean to publish.

## 2. Transcript and exemption extraction

Sign in as the Programme Director. Open Nadia in **Assigned transfer cases** after assignment, or use [Sofia Hassan, CT-2027-D905](http://127.0.0.1:8765/exemptions/141) for a case with verified files already attached.

- **Extract transcript rows** under **Edit assessment inputs and module mappings**. Nadia’s searchable transcript returns **seven rows**. WB101 Programming Fundamentals has **3 credits and B+**. WB103 Computer Systems has **3 credits and A-**. WB205 Technical Writing retains **Pass**, and WB213 Digital Innovation retains **4 credits and A**. Sofia’s seeded transcript returns five rows.
- **Import a verified exemption form** and choose the verified Excel file with its published Intake A plan. Nadia’s form lists all 39 receiving modules and returns **four proposed mappings worth 12 credits**. It includes the prior study dates January 2025 to December 2026 and CGPA 3.33 / 4.00. Complete the source codes WB101–WB104 and grading scale from the transcript. Verify eligibility, choose **Vertical** for this scenario, and save as **Assessment completed** when you are ready to move the case forward.
- File **06** is an image-only alternative to the transcript. Preview shows the scan. Extraction requires a searchable PDF, so use manual entry or replace it with file 04. Replacing evidence after assignment requires verification and reassignment.
- Extraction produces review inputs. A staff member confirms and saves mappings. Academic policy and formally awarded credits are separate parts of the process.

## 3. Review, student routes and audit

- Open [Intake A](http://127.0.0.1:8765/intake-templates/16) and [Intake B](http://127.0.0.1:8765/intake-templates/17) as the PD or Dean to compare the nine-semester grids. Use the [Intake B draft](http://127.0.0.1:8765/intake-templates/18) to demonstrate moving a module and undoing the placement.
- [Rayyan Iskandar, CT-2027-D908](http://127.0.0.1:8765/case-planning/144/review) is a complete draft waiting for the Dean. Open **Review decision** or return a module-specific note to show how a revision is requested. [Mei Chen, CT-2027-D909](http://127.0.0.1:8765/case-planning/145) uses an intentionally low **2-credit term limit**. The placement blockers show why 3-credit modules cannot fit.
- Isaac’s student login opens the full standard route. Avery’s student login can switch between **Default intake plan**, **Personalised plan** and **Changes only**. Avery has **four exemptions worth 12 credits**, **108 credits scheduled** and a move for **Computing and Society** from January to May 2027 in the published revision.
- In **Credit completion**, filter to DCS9 for a mix of passed results, failed attempts, in-progress modules and recognised transfer credit. As System Administrator, open [Audit log](http://127.0.0.1:8765/management/audit) to inspect recorded actions by case, actor and date. The Officer’s activity log shows the actions within that role’s scope.

## 4. Curriculum import exercise

As the System Administrator or an academic user with import permission, upload file **07** in **Academic Data Import**. Extraction should show **two tracks**, each with **39 modules**, **nine semesters**, and **120 credits**. The separate exercise code is **DCS9LAB**. You can review the extracted rows without affecting DCS9. Confirming the import requires the receiving programme and module classifications to be reviewed. Publishing makes the new template available for admissions.

All applicant records, prior institutions, forms, grades and programme schedules in this pack are fictional examples for the local presentation.
