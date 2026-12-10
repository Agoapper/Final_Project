# Final_Project
# School Internship Management Platform (PHP)

A web application and REST API built in **PHP** to manage the internship workflow between the **School**, **Students**, and **Companies**.

## Business Workflow
1. **The School** manages the student list, tracks internship search progress, and sends notifications/reminders to students who have not found an internship yet.
2. **The Student** logs in to enter their personal details and submits the contact details of the internship supervisor so that the latter can log in
3. **The Company** logs in and enters the specific details of the work placement offer (supervisor, location, salary, working hours...) to draw up the internship agreement
4. **The School** reviews the private offer and approves (or rejects) it before generating the internship agreement.

## Roles & Authentication
- `school`: manages students, sends reminders/notifications to students without internships, and performs final validation on offers and agreements.
- `student`: views their internship status/offer and submits company contact details once an internship is found.
- `company`: logs in with linked credentials/access, and creates or updates private internship offers agreed upon with a student.

## General Team Split (3 Members)
- **Member 1 : Agoapper**: Students & reminders (student list, internship status, notifications for students without an internship).
- **Member 2 **: Company contacts & private offers (company contact submitted by the student, private internship offer agreed with the student).
- **Member 3 : Kenrzq** : School validation & agreements (school review/approval of private offers and internship agreements).


