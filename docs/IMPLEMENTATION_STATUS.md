# Implementation Status and Gaps

This file aligns report claims with current code implementation.

## Implemented

- Role-based access control for all main users
- Customer registration with email OTP verification
- Customer/vehicle registration and request intake
- Service request lifecycle with status history
- Multi-mechanic team assignment and lead mechanic handling
- Inventory part request, issue, and receipt confirmation
- Invoice issuing and manual payment recording
- Paid receipt generation and controlled access
- Admin reports and audit logs
- In-app notifications and selected email notifications
- In-app low-stock alerts for inventory managers
- Chapa payment gateway (initialize, callback, server-side verify, webhook) — **test/sandbox mode only**, not live production keys

## Partially Implemented

- Notification requirement:
  - Email: implemented for verification and selected workflow events
  - SMS: not implemented yet
- Chapa: integrated against Chapa’s API using **test credentials**; live merchant/production mode is not configured for this release

## Not Implemented (Current Scope)

- SMS gateway integration
- Multi-branch synchronization
- Offline client synchronization

## Important Report Alignment Notes

If your written report states that Chapa runs in **live/production** mode or that SMS notifications are implemented, update those sections to match this repository (Chapa test mode only; no SMS).
