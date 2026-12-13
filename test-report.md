# Week 5 Test Report

## Environment

- Local application: http://127.0.0.1:8015
- Database: isolated SQLite database created for this browser test.
- User: disposable Week 5 test administrator; no existing application data was used.

## Results

| Check | Result |
| --- | --- |
| Automated test suite | Passed: 21 tests, 96 assertions |
| JavaScript syntax check | Passed |
| Vite production build | Passed |
| Task list and pagination | Passed: initial list showed 10 of 13 tasks |
| Debounced search | Passed: 12 matching tasks; 10 on page 1 and 2 on page 2 |
| Search pagination | Passed: search term remained active when moving to page 2 |
| Delete confirmation and AJAX delete | Passed: confirmation loaded, delete completed, and the deleted task no longer appeared |

## Screenshot

The screenshot shows the filtered task list and pagination controls after the delete test.

![Week 5 task search and pagination](./test-report-screenshot.png)

## Notes

The server is still running at http://127.0.0.1:8015. The test account and task data are confined to the isolated SQLite database.
