# Day 58 Expected Bad Request Responses

All 16 requests in `bad_requests.http` are expected to return:

- **HTTP status:** `422 Unprocessable Entity`
- **Error code:** `validation_failed`
- **Response format:** Standard Addis Eats API error envelope.

| # | Test case | Expected status | Expected error code |
|---|---|---:|---|
| 1 | Create dish — missing required fields | 422 | `validation_failed` |
| 2 | Create dish — negative price | 422 | `validation_failed` |
| 3 | Create dish — zero price | 422 | `validation_failed` |
| 4 | Create dish — invalid delivery area | 422 | `validation_failed` |
| 5 | Create dish — non-integer price | 422 | `validation_failed` |
| 6 | Update dish — invalid price | 422 | `validation_failed` |
| 7 | Update dish — invalid fasting value | 422 | `validation_failed` |
| 8 | Create restaurant — missing required fields | 422 | `validation_failed` |
| 9 | Create restaurant — invalid area | 422 | `validation_failed` |
| 10 | Create restaurant — invalid phone | 422 | `validation_failed` |
| 11 | Update restaurant — invalid phone | 422 | `validation_failed` |
| 12 | Update restaurant — invalid area | 422 | `validation_failed` |
| 13 | Create order — missing required fields | 422 | `validation_failed` |
| 14 | Create order — invalid delivery area | 422 | `validation_failed` |
| 15 | Create order — invalid phone | 422 | `validation_failed` |
| 16 | Create order — nonexistent dish ID | 422 | `validation_failed` |

## Expected error envelope

Every response should follow this structure:

\`\`\`json
{
  "error": {
    "code": "validation_failed",
    "message": "The given data was invalid.",
    "meta": {
      "field": [
        "The field is invalid."
      ]
    }
  }
}
\`\`\`

The actual message and field names may differ depending on the validation rule. The important requirements are the HTTP status, error code, and consistent envelope.

## Important testing notes

- Tests 6 and 7 require an existing dish with ID `1`.
- Tests 11 and 12 require an existing restaurant with slug `kategna`.
- Test 16 checks the `exists` validation rule for `dish_id`.
- If a target record does not exist, route model binding may return `404 not_found` before validation is reached.

## Day 58 proof requirements

The lesson asks us to demonstrate at least eight bad requests, each returning `422` or `409`, using the same error envelope, with no unexpected `500` responses.