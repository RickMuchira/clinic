# Billing line-item states

The bill view derives a display state without changing `Charge.status` or
`Prescription.status`. States are evaluated in this order; the first matching
rule wins.

| Priority | Display state | Condition                                 | Badge colour |
| -------- | ------------- | ----------------------------------------- | ------------ |
| 1        | `voided`      | Charge status is `void`                   | Red          |
| 2        | `dispensed`   | Linked prescription status is `dispensed` | Blue         |
| 3        | `paid`        | Charge status is `paid`                   | Green        |
| 4        | `invoiced`    | Charge status is `invoiced`               | Yellow       |
| 5        | `pending`     | No higher-priority condition matches      | Neutral      |

Pending uses the existing secondary badge; paid and invoiced use the theme's
success and warning colours, dispensed uses the existing blue utility colours,
and voided uses the destructive badge.

Charges do not have a `prescription_id` foreign key. `charge_source_type` and
`charge_source_id` form the exact source link: `Prescribe` creates prescription
charges with type `prescription` and the prescription UUID as the source ID.
The bill derives dispensing state from that pair and the linked prescription's
status. This works for existing records, so no schema change or backfill is
needed; matching by visit and service is not used.
