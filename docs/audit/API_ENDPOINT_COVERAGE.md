# Endpoint coverage HAI+ tanpa OTP

1 Desember 2026. Inventory runtime `php artisan route:list --path=api --json`: 105 method/template, HEAD tidak dihitung terpisah. Baseline sesi 107; added 2, removed 4. Daftar memakai route/controller/gate saat ini, menggantikan tabel audit lama yang memuat endpoint dan status OTP.

| Run final | PASS | FAIL | SKIP | Assertions | Durasi logger | Endpoint HTTP |
|---|---:|---:|---:|---:|---:|---:|
| SQLite memory, `php artisan test` | 181 | 0 | 0 | 2687 | 29.319 s | 105/105 |
| MySQL 8.4.3 disposable, `./scripts/api-test.ps1 -Scope MySqlApi` | 160 | 0 | 0 | 2471 | 65.564 s | 105/105 |
| MySQL constraints/service/concurrency, `./scripts/api-test.ps1 -Scope MySql` | 51 | 0 | 0 | 525 | 49.402 s | 0/105 |

Angka coverage berarti registered method/template yang benar-benar dipanggil, termasuk denial. Tidak menyatakan seluruh branch, role/state, atau payload telah teruji. Kolom status mempertahankan bukti apakah sukses 2xx juga terjadi; non-HTTP/service/concurrency bukan endpoint coverage. Tidak ada endpoint registered yang tidak dipanggil pada kedua suite final. Kebijakan/pengiriman target, FE activation dan recovery pengganti belum diimplementasikan/dicakup runtime.

Seluruh **105/105 endpoint memiliki respons 2xx** pada SQLite dan MySQL. Keberhasilan satu scenario per endpoint tetap tidak membuktikan seluruh branch bisnis.

Log bukti:

- `20261201-100346-15896-35aed564.jsonl`: SQLite memory, `php artisan test`.
- `20261201-100507-18656-a911dddf.jsonl`: MySQL 8.4.3 disposable, `./scripts/api-test.ps1 -Scope MySqlApi`.
- `20261201-100523-15188-0b7ef42e.jsonl`: MySQL constraints/service/concurrency, `./scripts/api-test.ps1 -Scope MySql`.

| Method | URI | Controller | Gate | Status SQLite | Status MySQL |
|---|---|---|---|---|---|
| GET | `/api/activation/agreements` | `ActivationController@agreements` | activation grant | 200, 403 | 200, 403 |
| GET | `/api/activation/agreements/{agreement}/download` | `ActivationController@agreementDownload` | activation grant | 200, 403, 404 | 200, 403, 404 |
| POST | `/api/activation/completion` | `ActivationController@complete` | activation grant | 204, 403, 409, 419, 422, 500, 503 | 204, 403, 409, 419, 422, 500, 503 |
| GET | `/api/activation/policies` | `ActivationController@policies` | activation grant | 200, 403 | 200, 403 |
| POST | `/api/activation/session` | `ActivationController@start` | public + CSRF | 200, 403, 419, 422, 429 | 200, 403, 419, 422, 429 |
| POST | `/api/admin/member-accounts` | `ProgramMemberController@storeAccount` | manage-program-members | 201, 401, 403, 409, 422, 500 | 201, 401, 403, 409, 422, 500 |
| PATCH | `/api/admin/member-accounts/{account}` | `ProgramMemberController@updateAccount` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/message-deliveries` | `MessageDeliveryController@index` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/mission-assignments/{assignment}` | `MissionSubmissionController@adminShow` | manage-program-members | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/admin/mission-assignments/{assignment}/assets/{asset}` | `MissionSubmissionController@adminDownload` | manage-program-members | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/admin/mission-assignments/{assignment}/cancellation` | `OperationalMissionController@cancel` | manage-program-members | 204, 401, 403 | 204, 401, 403 |
| POST | `/api/admin/mission-assignments/{assignment}/submissions/{submission}/review` | `MissionSubmissionController@review` | manage-program-members | 204, 401, 403, 404, 409, 422, 500, 503 | 204, 401, 403, 404, 409, 422, 500, 503 |
| GET | `/api/admin/mission-submissions` | `MissionSubmissionController@adminIndex` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/missions` | `OperationalMissionController@index` | manage-program-members | 200, 401, 403, 422 | 200, 401, 403, 422 |
| POST | `/api/admin/missions` | `OperationalMissionController@store` | manage-program-members | 201, 401, 403, 422 | 201, 401, 403, 422 |
| PUT | `/api/admin/missions/{mission}` | `OperationalMissionController@update` | manage-program-members | 200, 401, 403, 404, 422 | 200, 401, 403, 404, 422 |
| POST | `/api/admin/missions/{mission}/assignments` | `OperationalMissionController@assign` | manage-program-members | 201, 401, 403, 404, 409, 422, 500 | 201, 401, 403, 404, 409, 422, 500 |
| GET | `/api/admin/point-rules` | `PointRuleController@index` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/admin/point-rules` | `PointRuleController@store` | manage-program-members | 201, 401, 403, 422, 500 | 201, 401, 403, 422, 500 |
| PUT | `/api/admin/point-rules/{rule}` | `PointRuleController@update` | manage-program-members | 200, 201, 401, 403 | 200, 201, 401, 403 |
| DELETE | `/api/admin/point-rules/{rule}` | `PointRuleController@destroy` | manage-program-members | 204, 401, 403 | 204, 401, 403 |
| GET | `/api/admin/program-members` | `ProgramMemberController@index` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/admin/program-members` | `ProgramMemberController@store` | manage-program-members | 201, 401, 403, 409, 422, 500 | 201, 401, 403, 409, 422, 500 |
| PATCH | `/api/admin/program-members/{programMember}` | `ProgramMemberController@update` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| PATCH | `/api/admin/program-members/{programMember}/activation` | `ProgramMemberController@activate` | manage-program-members | 204, 401, 403, 409, 422, 500 | 204, 401, 403, 409, 422, 500 |
| POST | `/api/admin/program-members/{programMember}/agreements` | `AgreementController@store` | manage-program-members | 201, 401, 403 | 201, 401, 403 |
| PATCH | `/api/admin/program-members/{programMember}/approval` | `ProgramMemberController@approve` | manage-program-members | 204, 401, 403, 404, 409, 422, 500 | 204, 401, 403, 404, 409, 422, 500 |
| GET | `/api/admin/program-members/{programMember}/checkins` | `ParticipationController@checkins` | manage-program-members | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/admin/program-members/{programMember}/invitations` | `ActivationController@invite` | manage-program-members | 201, 401, 403, 429 | 201, 401, 403, 429 |
| DELETE | `/api/admin/program-members/{programMember}/invitations` | `ActivationController@revoke` | manage-program-members | 204, 401, 403 | 204, 401, 403 |
| POST | `/api/admin/program-members/{programMember}/point-adjustments` | `PointWalletController@adjust` | manage-program-members | 200, 201, 401, 403, 409, 422, 500, 503 | 200, 201, 401, 403, 409, 422, 500, 503 |
| POST | `/api/admin/program-members/{programMember}/point-transactions/{transaction}/reversal` | `PointWalletController@reverse` | manage-program-members | 200, 401, 403, 500 | 200, 401, 403, 500 |
| POST | `/api/admin/program-members/{programMember}/transitions` | `ProgramMemberController@transition` | manage-program-members | 204, 401, 403, 409 | 204, 401, 403, 409 |
| GET | `/api/admin/program-members/{programMember}/wallet` | `PointWalletController@adminShow` | manage-program-members | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/admin/programs` | `ProgramMemberController@programs` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/programs/{program}/leaderboard` | `LeaderboardController@adminShow` | manage-program-members | 200, 401, 403, 422 | 200, 401, 403, 422 |
| GET | `/api/admin/programs/{program}/participation` | `ParticipationController@index` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/programs/{program}/participation/export` | `ParticipationController@export` | manage-program-members | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/admin/referrals` | `ReferralController@index` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/referrals/{referral}` | `ReferralController@show` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/referrals/{referral}/candidate` | `ReferralController@candidate` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/admin/referrals/{referral}/review` | `ReferralController@review` | manage-program-members | 200, 401, 403, 409, 422, 500 | 200, 401, 403, 409, 422, 500 |
| GET | `/api/admin/reward-claims` | `RewardClaimController@index` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/reward-claims/{claim}` | `RewardClaimController@show` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/admin/reward-claims/{claim}/transitions` | `RewardClaimController@transition` | manage-program-members | 200, 401, 403, 409, 500 | 200, 401, 403, 409, 500 |
| GET | `/api/admin/rewards` | `RewardController@index` | manage-program-members | 200, 401, 403, 503 | 200, 401, 403, 503 |
| POST | `/api/admin/rewards` | `RewardController@store` | manage-program-members | 201, 401, 403, 422, 500 | 201, 401, 403, 422, 500 |
| GET | `/api/admin/rewards/{reward}` | `RewardController@show` | manage-program-members | 200, 401, 403, 404 | 200, 401, 403, 404 |
| PUT | `/api/admin/rewards/{reward}` | `RewardController@update` | manage-program-members | 200, 401, 403, 409 | 200, 401, 403, 409 |
| DELETE | `/api/admin/rewards/{reward}` | `RewardController@destroy` | manage-program-members | 204, 401, 403 | 204, 401, 403 |
| GET | `/api/admin/vouchers` | `VoucherController@index` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/admin/vouchers/{voucher}` | `VoucherController@show` | manage-program-members | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/admin/vouchers/{voucher}/verification` | `VoucherController@verify` | manage-program-members | 200, 401, 403, 404, 409, 422, 500 | 200, 401, 403, 404, 409, 422, 500 |
| GET | `/api/csrf-cookie` | `SessionController@csrfCookie` | public + CSRF | 204, 429 | 204, 429 |
| POST | `/api/login` | `SessionController@store` | public + CSRF | 200, 419, 422, 429 | 200, 419, 422, 429 |
| GET | `/api/me` | `SessionController@show` | access-hai | 200, 401, 403, 429 | 200, 401, 403, 429 |
| GET | `/api/member/consents` | `MemberConsentController@index` | access-member | 200, 401, 403 | 200, 401, 403 |
| DELETE | `/api/member/consents/leaderboard_display` | `MemberConsentController@withdrawDisplay` | access-member | 204, 401, 403 | 204, 401, 403 |
| POST | `/api/member/consents/{type}` | `MemberConsentController@store` | access-member | 204, 401, 403, 409, 422, 503 | 204, 401, 403, 409, 422, 503 |
| DELETE | `/api/member/consents/{type}` | `MemberConsentController@withdraw` | access-member | 204, 401, 403 | 204, 401, 403 |
| GET | `/api/member/message-deliveries` | `MessageDeliveryController@index` | access-own-privacy | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/member/profile` | `MemberProfileController@show` | access-member | 200, 401, 403 | 200, 401, 403 |
| PATCH | `/api/member/profile` | `MemberProfileController@update` | access-member | 200, 401, 403, 419, 422 | 200, 401, 403, 419, 422 |
| GET | `/api/member/programs` | `MemberProgramController@index` | access-member | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/member/programs/{membership}/activities` | `TrackerController@activities` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/member/programs/{membership}/activities` | `TrackerController@storeActivity` | access-member | 201, 401, 403, 404, 422 | 201, 401, 403, 404, 422 |
| GET | `/api/member/programs/{membership}/agreements` | `MemberProgramController@agreements` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/member/programs/{membership}/agreements/{agreement}/acceptance` | `AgreementController@accept` | access-member | 204, 401, 403, 409 | 204, 401, 403, 409 |
| GET | `/api/member/programs/{membership}/agreements/{agreement}/download` | `AgreementController@download` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/member/programs/{membership}/checkins` | `MemberProgramController@checkin` | access-member | 200, 201, 401, 403, 404, 409, 503 | 200, 201, 401, 403, 404, 409, 503 |
| GET | `/api/member/programs/{membership}/home` | `MemberProgramController@home` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/member/programs/{membership}/leaderboard` | `LeaderboardController@memberShow` | access-member | 200, 401, 403, 404, 422, 503 | 200, 401, 403, 404, 422, 503 |
| GET | `/api/member/programs/{membership}/mission-assignments` | `MissionSubmissionController@memberIndex` | access-member | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/member/programs/{membership}/mission-assignments/{assignment}` | `MissionSubmissionController@memberShow` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/member/programs/{membership}/mission-assignments/{assignment}/assets/{asset}` | `MissionSubmissionController@memberDownload` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/member/programs/{membership}/mission-assignments/{assignment}/submissions` | `MissionSubmissionController@store` | access-member | 201, 401, 403, 404, 409, 422, 429 | 201, 401, 403, 404, 409, 422, 429 |
| GET | `/api/member/programs/{membership}/notification-preferences` | `InAppNotificationController@preferences` | access-member | 200, 401, 403 | 200, 401, 403 |
| PATCH | `/api/member/programs/{membership}/notification-preferences` | `InAppNotificationController@updatePreferences` | access-member | 200, 401, 403, 422 | 200, 401, 403, 422 |
| GET | `/api/member/programs/{membership}/notifications` | `InAppNotificationController@index` | access-member | 200, 401, 403, 404, 422, 503 | 200, 401, 403, 404, 422, 503 |
| PATCH | `/api/member/programs/{membership}/notifications/{notification}` | `InAppNotificationController@update` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/member/programs/{membership}/photos` | `TrackerController@photos` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/member/programs/{membership}/photos` | `TrackerController@storePhoto` | access-member | 201, 401, 403, 404, 422, 429, 500, 503 | 201, 401, 403, 404, 422, 429, 500, 503 |
| GET | `/api/member/programs/{membership}/photos/{photo}/download` | `TrackerController@download` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/member/programs/{membership}/privacy-requests` | `PrivacyController@index` | access-own-privacy | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/member/programs/{membership}/privacy-requests` | `PrivacyController@store` | access-own-privacy | 200, 201, 401, 403 | 200, 201, 401, 403 |
| GET | `/api/member/programs/{membership}/privacy-requests/{privacy}/export` | `PrivacyController@export` | access-own-privacy | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/member/programs/{membership}/privacy-requests/{privacy}/photos/{photo}` | `PrivacyController@exportPhoto` | access-own-privacy | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/member/programs/{membership}/referral-code` | `ReferralController@code` | access-member | 200, 401, 403, 419, 429 | 200, 401, 403, 419, 429 |
| GET | `/api/member/programs/{membership}/referrals` | `ReferralController@memberIndex` | access-member | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/member/programs/{membership}/referrals` | `ReferralController@store` | access-member | 200, 201, 401, 403, 409, 422 | 200, 201, 401, 403, 409, 422 |
| GET | `/api/member/programs/{membership}/referrals/{referral}` | `ReferralController@memberShow` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/member/programs/{membership}/referrals/{referral}/resubmission` | `ReferralController@resubmit` | access-member | 200, 401, 403, 409 | 200, 401, 403, 409 |
| GET | `/api/member/programs/{membership}/reward-claims` | `RewardClaimController@memberIndex` | access-member | 200, 401, 403 | 200, 401, 403 |
| POST | `/api/member/programs/{membership}/reward-claims` | `RewardClaimController@store` | access-member | 200, 201, 401, 403, 404, 409, 422, 500 | 200, 201, 401, 403, 404, 409, 422, 500 |
| GET | `/api/member/programs/{membership}/reward-claims/{claim}` | `RewardClaimController@memberShow` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/member/programs/{membership}/reward-claims/{claim}/cancellation` | `RewardClaimController@cancel` | access-member | 200, 401, 403, 404, 409, 500 | 200, 401, 403, 404, 409, 500 |
| GET | `/api/member/programs/{membership}/rewards` | `RewardController@memberIndex` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/member/programs/{membership}/vouchers` | `VoucherController@memberIndex` | access-member | 200, 401, 403 | 200, 401, 403 |
| GET | `/api/member/programs/{membership}/vouchers/{voucher}` | `VoucherController@memberShow` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/member/programs/{membership}/wallet` | `PointWalletController@memberShow` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| GET | `/api/member/programs/{membership}/weights` | `TrackerController@weights` | access-member | 200, 401, 403, 404 | 200, 401, 403, 404 |
| POST | `/api/member/programs/{membership}/weights` | `TrackerController@storeWeight` | access-member | 201, 401, 403, 404, 422 | 201, 401, 403, 404, 422 |
| DELETE | `/api/member/programs/{membership}/{kind}/{entry}` | `PrivacyController@destroy` | access-own-privacy | 204, 401, 403, 404 | 204, 401, 403, 404 |
| PATCH | `/api/member/programs/{membership}/{kind}/{entry}` | `PrivacyController@update` | access-member | 204, 401, 403 | 204, 401, 403 |
| DELETE | `/api/session` | `SessionController@destroy` | session | 204, 401, 419 | 204, 401, 419 |

## Endpoint retired

POST /api/activation/otp, /api/activation/verification, /api/account-recovery, /api/member/phone-change: 404 untuk guest dan akun login, diuji dalam HaiClosedRegistrationTest. Registration/reset publik tidak terdaftar. Request unmatched tidak menambah coverage 105 endpoint.

API suite MySQL menjalankan seluruh tests/Feature/Api melalui harness terverifikasi, bukan meniru endpoint dengan HTTP manual. Test migration/isolasi SQLite di luar direktori API tidak diklaim sebagai regression MySQL. Test demo seeder sukses hanya pada SQLite memory; MySQL secara sengaja menolak seeder dan assertion refusal tetap dijalankan.
