# Implementation Plan

## Milestones

1. Foundation and PostgreSQL
2. Fleet, route, tariff, and schedule
3. Search and guest booking
4. OTP and seat hold
5. Payment and refund
6. Ticket and check-in
7. Trip operations and notifications
8. Dashboard, reports, audit, trash, and backup
9. Concurrency, security, recovery, and UAT

## Progress

- [x] Laravel and PostgreSQL foundation
- [x] Super Admin authentication scaffolding
- [x] Fleet, route, tariff, seat layout, and schedule data
- [x] Public schedule search
- [x] Guest booking draft and seat hold
- [x] OTP development flow
- [ ] Production WhatsApp provider credentials
- [ ] Production payment gateway credentials
- [ ] Ticket WhatsApp delivery to selected provider
- [x] QR check-in and manual booking-code fallback
- [x] Trip, refund, reporting, audit, Trash, and backup

## Open decisions

The following values remain TBD and must not be hard-coded as final:

- DP percentage
- Customer cancellation/refund policy
- Overdue DP refund policy
- WhatsApp provider and OTP policy
- Payment gateway
- Hosting and file storage
- Financial/audit retention period
- Automatic trip transition details

During development, placeholders stay behind configuration or disabled feature
flags and are not presented as production decisions.
