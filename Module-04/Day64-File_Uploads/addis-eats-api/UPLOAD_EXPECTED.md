# Day 64 upload request expectations

Run these requests with a valid manager Bearer token and a dish id that exists. The multipart field name is `image`.

| Fixture | Expected result | Reason |
|---|---:|---|
| `valid-jpeg.jpg` | 201 | Valid JPEG, accepted dimensions and size. |
| `valid-png.png` | 201 | Valid PNG, accepted dimensions and size. |
| `valid-webp.webp` | 201 | Valid WebP, accepted dimensions and size. |
| `valid-jpeg-2.jpg` | 201 | Another valid image. |
| `oversized.jpg` | 422 `validation_failed` | More than 5120 KB. |
| `renamed-php.jpg` | 422 `validation_failed` | PHP source renamed as JPEG; it is not an image. |
| `zero-byte.jpg` | 422 `validation_failed` | Empty file cannot decode as an image. |
| `tiny.jpg` | 422 `validation_failed` | Dimensions are below 400×400. |
| `too-wide.jpg` | 422 `validation_failed` | Width exceeds 4000 pixels. |
| `wrong-type.txt` | 422 `validation_failed` | Not an allowed image type. |
| `valid-png-2.png` | 201 | Valid PNG. |
| `valid-webp-2.webp` | 201 | Valid WebP. |

A successful upload returns 201 and a `data.image_url`. A validation failure returns 422 with `error.code=validation_failed`.
