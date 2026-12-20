# Test Cases

Run all of them with `D:\xampp\php\php.exe docs\api_test.php` from the project folder. Last run: 19 December 2026, PHP 8.2 and XAMPP MySQL, all passed.

| ID | Type | Scenario | Expected result | Status |
| --- | --- | --- | --- | --- |
| TC-01 | Positive | Student registers with valid details | 201, signed in as a student | Pass |
| TC-02 | Positive | Student submits a valid complaint | 201, ticket number returned | Pass |
| TC-03 | Positive | Student opens their complaint list | Only their own complaints are listed | Pass |
| TC-04 | Positive | Admin resolves a complaint with a remark | Status and remark appear when the student opens the complaint | Pass |
| TC-05 | Positive | Admin filters complaints by category | Only complaints from the selected category are listed | Pass |
| TC-06 | Positive | Admin opens the summary report | Totals match the stored complaints | Pass |
| TC-07 | Negative | Register with an email already in use | 409, rejected | Pass |
| TC-08 | Negative | Sign in with a wrong password | 401, rejected | Pass |
| TC-09 | Negative | Submit a complaint titled "Fan" | 422, title too short | Pass |
| TC-10 | Negative | Student tries to update a status | 403, rejected | Pass |
| TC-11 | Negative | Student opens another student's complaint | 403, rejected | Pass |
| TC-12 | Negative | Admin saves an update that changes nothing | 409, rejected | Pass |
| TC-13 | Negative | Signed-out visitor requests complaints | 401, rejected | Pass |
| TC-14 | Negative | Student chooses Admin when signing in | 403, rejected | Pass |
