# PowerWatch frontend/backend integration contract (draft)

This document is the hand-off between the two frontend developers and the backend developers. Agree changes as a team before implementing endpoints.

## Suggested endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/auth/register.php` | Create account |
| POST | `/api/auth/login.php` | Authenticate user and start PHP session |
| POST | `/api/auth/logout.php` | End session |
| GET | `/api/user/profile.php` | Return current user's profile |
| PUT/POST | `/api/user/profile-update.php` | Update current user's profile |
| GET | `/api/dashboard/summary.php` | Household summary and trends |
| GET | `/api/appliances/list.php` | List household appliances and latest readings |
| GET | `/api/appliances/readings.php` | Appliance readings for a selected period |
| GET | `/api/tracker/entries.php` | Meter readings and top-up history |
| POST | `/api/tracker/meter-reading.php` | Save a cumulative meter reading |
| POST | `/api/tracker/top-up.php` | Save a prepaid top-up |
| POST | `/api/tracker/budget.php` | Create/update a monthly budget |

These are proposed names, not existing endpoints. Backend teammates should confirm final names and methods.

## Shared data fields

### User
- `userId`: integer
- `fullName`: string
- `email`: string
- `profileImage`: string or null
- `createdAt`: ISO 8601 datetime

### Dashboard summary
- `totalConsumptionKwh`: number — energy used in the selected period
- `currentPowerW`: number — instantaneous household power
- `estimatedCreditGhs`: number or null — estimate, not a guaranteed meter balance
- `estimatedDaysRemaining`: number or null
- `dailyConsumptionKwh`: number
- `monthlyBudgetGhs`: number or null
- `topUpSpendGhs`: number — actual top-ups recorded in the month
- `periodLabel`: string
- `lastUpdated`: ISO 8601 datetime

### Appliance
- `applianceId`: integer
- `name`: string
- `category`: string
- `ratedPowerW`: number
- `currentPowerW`: number
- `energyTodayKwh`: number
- `status`: `on` or `off`
- `updatedAt`: ISO 8601 datetime

### Meter reading
- `readingId`: integer
- `meterValueKwh`: number — cumulative meter value
- `recordedAt`: ISO 8601 datetime
- `note`: string or null

### Top-up
- `topUpId`: integer
- `amountGhs`: number
- `recordedAt`: ISO 8601 datetime
- `unitsAddedKwh`: number or null

## Example dashboard JSON
```json
{
  "totalConsumptionKwh": 86.4,
  "currentPowerW": 1240,
  "estimatedCreditGhs": 42.5,
  "estimatedDaysRemaining": 6,
  "dailyConsumptionKwh": 5.8,
  "monthlyBudgetGhs": 250,
  "topUpSpendGhs": 150,
  "periodLabel": "This month",
  "lastUpdated": "2026-12-05T10:30:00Z"
}
```

## Important calculation rules
1. Power is measured in watts (W); energy is measured in kilowatt-hours (kWh).
2. Energy in kWh = power in kW × time in hours.
3. A cumulative meter reading is not the same as a top-up. Consumption between readings is the later meter value minus the earlier meter value.
4. A top-up amount in GH₵ is money paid, not energy consumed.
5. Appliance-level usage in this project is simulated unless actual appliance sensors are introduced. Label it clearly as simulated.
6. A household meter reading provides a household total; it cannot identify individual appliance consumption by itself.

## Security and access
- Use PHP sessions for authentication.
- Validate every request on the server, even if the browser validates it too.
- Enforce that users can only view or modify records belonging to their own household/account.
- Store password hashes, never plaintext passwords.
- Use prepared statements for database queries.
- Do not trust `userId` supplied by the browser; derive the authenticated user from the session.
- Use secure session cookie settings appropriate to the school's server (HttpOnly, Secure when HTTPS is enabled, and SameSite).
