# Credit Transfer portal role changes

The portal has five roles. Staff and former role records remain in the database together with their activity history. A lecturer can be assigned a portal role through Staff and roles. A former Consultant account requires a new assignment from the System Administrator.

## System Administrator

- Student records includes filters, details, edits, archive and restore. Restoring the account retains its linked case, uploads and study plans.
- Staff and roles covers staff details, programme or faculty scope, deactivation and academic import or publication permissions. The page also lists cases assigned to inactive or ineligible PICs.
- Audit log includes restricted-record and file access and filters for staff, action, student ID, case reference and date.
- Intake rotation stores the university’s reference January, May or September intake and A/B group. The setting applies to new assignments, including across calendar years.
- Academic Data Import supports review of university curriculum files.

**Removed from this role** — provisional case entry and review, PIC assignment, payment confirmation and activation, exemption decisions, bulk roster and credit-transfer uploads, category administration, manual PLO sync, database inspector and the operations console. PostgreSQL operations are managed through the database service and command line.

## Administration Officer

- Provisional records covers data entry, official ID when available, programme and intake, A/B assignment, document checklist and upload history. A credit-transfer form is required before case assignment.
- Only an active PD in the case’s programme is eligible as PIC. Each assignment records the previous and new PIC as well as the email outcome. Failed email can be retried from the case.
- Activation records confirmed registration and payment, the selected reviewed plan version and its attached Excel or PDF file. The same provisional case is linked to the active student.
- Officers can create, edit and deactivate their own individually named subaccounts. They can delegate data entry, documents and assignment. Activity log includes their own actions and their subaccounts’ actions.

**Removed from this role** — university-wide staff CRUD, assignment of system roles, lecturer management, direct student activation outside the provisional case and academic decision tools.

## Programme Director

- Assigned transfer cases limits assessments and documents to the assigned PD and the PD’s programmes. The assessment records accepted, rejected and pending mappings. Approved credits are counted once per subject.
- Intake templates provides a 3 × 3 preview, module and prerequisite editing, confirmed offerings, independent duplication, publication and archive. A published template is revised through a new draft.
- Personalised planning uses the intake curriculum, eligible teaching terms, accepted equivalents, completed modules, prerequisites and credit limits. Staff can compare available routes, revise placements, lock terms, export a reviewed version and publish it after activation.
- Credit completion and Student study plans provide scoped filters, detail pages, Excel and print layouts. Academic Data Import appears when the administrator grants it.

**Removed from this role** — legacy special-status approvals, batch approvals, direct student status edits, graduation dossiers, unmanaged module overrides and unrestricted cross-programme student searches.

## Dean

- The Dean’s faculty determines visible programmes, templates, reports, student details and published plan history.
- The Dean may generate and revise a plan using the PD’s assessed transfer mappings. Publication requires the account’s publication permission.
- Offering impact compares current and hypothetical module availability. The scenario is an estimate based on the programme rules and currently published cases.

**Removed from this role** — owning the transfer assessment, setting transfer award decisions, mandatory second approval of every individual plan, legacy special-status approvals and access to students outside the faculty.

## Student

- Default Intake Study Plan shows the retained intake template and subjects by semester.
- My Personalised Study Plan shows the student’s own published version, completion estimate, conditional or projected placements and credit totals. When there is no publication, the page says so.

**Removed from this role** — self-service transfer uploads, application management, follow-up tasks, graduation dossiers, private messaging and plan download or editing actions. The two plan screens are read-only.

## Shared changes and setup

- The standalone Lecturer workspace and Admissions or Consultant workspace were retired. Old feature URLs reject access when they fall outside the current role.
- The five roles retain sign-in, account security and sign-out. The Academic Hub can still link to its separate university systems.
- Configure PD programmes and Dean faculties under Staff and roles. Set the official A/B reference intake and confirm which module offerings and prerequisite rules the university accepts.
- The planner evaluates a bounded set of routes. It labels projected offerings and unresolved requirements. Course staff should confirm the real teaching calendar and the programme’s elective choices.
- The print views support both physical printing and saving a PDF through the browser. The Excel download creates an XLSX workbook.
- Curriculum import supports XLSX and searchable PDF. Staff review extracted rows before publication. Excel originals can be downloaded for comparison, and PDFs can be previewed from the import screen. Scanned pages require a readable source or manual entry.
- The intake categories are mutually exclusive in this build. If the university permits an international or exchange student to be a credit-transfer applicant as well, confirm that rule before collecting those overlapping classifications.
- The existing repository test suite includes the former role contract. The revised role acceptance suite is `RoleRequirementsWorkflowTest`.
