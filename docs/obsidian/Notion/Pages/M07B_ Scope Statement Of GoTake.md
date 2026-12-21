# M07B_ Scope Statement Of GoTake

[Sumber di Notion](https://app.notion.com/p/3f361b197acf8040ab42d585ae802f02)

# **1. Project Justification**

GoTake replaces scattered manual item lending at Polinema with one centralized web app. Today, department labs log loans in a ledger book with a KTP as collateral, while non-lab items go through General Affairs with an official letter to the Deputy Director 2 (Wadir 2) and a KTM as collateral.
As a result, students must ask each unit one by one whether an item exists and is free on their date. A BEM student we interviewed rated this process 7 out of 10 for hassle, and it can take up to a week. GoTake brings inventory, requests, verification, and returns into a single system.

# **2. Deliverables and Acceptance Criteria**

GoTake has six deliverables, each considered done only when its acceptance criteria are met.



| No. | Deliverable | Acceptance criteria (done when...) |
| --- | --- | --- |
| 1 | Authentication and User Management module | Students and admins can log in with their own roles; admins can add, edit, and suspend accounts; users can change their password in My Profile |
| 2 | Item Inventory module | Students can view at least 10 items with category, location, and available stock; search and category filter respond within 2 seconds; admins can add, edit, and delete items and categories |
| 3 | Loan Request module | Students can request one or several items in a single request; requests for items with 0 stock are rejected by the system; request status shows in My Borrowings |
| 4 | Verification and Return module | Admins can approve or reject requests; on return, admins record item condition, return status, and the replacement amount manually; available stock updates automatically with status |
| 5 | Reports module | Admins can see monthly transactions, most borrowed items, and a fine recap; reports can be exported to CSV |
| 6 | Tested and Documented Application | All main pages pass functional testing with no critical bugs; all six database entities pass CRUD testing; the app is reachable through a demo hosting; the weekly logbook is complete for all 16 weeks |



# 3.**Exclusions**

The items below are explicitly not part of this project, which gives the team a basis to decline later requests.

- Digital issuing or management of the official loan letter to Wadir 2. The letter and disposition stay manual; GoTake only records the request after approval is obtained.
- Separate dashboards and access rights per managing unit. All items are managed by one centralized Admin role.
- Automatic calculation of fine or replacement amounts. The final amount is entered manually by the admin after negotiation.
- Integration with SIAKAD for debt-clearance letters.
- Digital KTM/KTP verification. Physical collateral is still handed over manually.
- Automatic WhatsApp/SMS notifications and online fine payment.
- A mobile app. Only a web version is built.

# 4.**Constraints**

The project runs under five limits that shape what the team can deliver.

- **Time:** 16 weeks, with milestones CP-1 to CP-4.
- **Team:** 5 student members, each covering more than one task.
- **Budget:** Rp 0 for development, and at most about Rp 150,000 per year for an optional domain.
- **Technical:** no access to a campus server, so the demo is deployed on free hosting.
- **External dependencies:** Wadir 2 approval runs manually outside the system, and the initial item data comes from each unit's manual records.
