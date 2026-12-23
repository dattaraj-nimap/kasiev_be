<?php

use App\Http\Controllers\Api\V1\AccessControlController;
use App\Http\Controllers\Api\V1\AdminAgencyManagementController;
use App\Http\Controllers\Api\V1\AdminAuditController;
use App\Http\Controllers\Api\V1\AdminDashboardController;
use App\Http\Controllers\Api\V1\AdminInvoiceController;
use App\Http\Controllers\Api\V1\AdminNotificationSettingController;
use App\Http\Controllers\Api\V1\AdminReportsController;
use App\Http\Controllers\Api\V1\AdminVehicleController;
use App\Http\Controllers\Api\V1\AdminVehicleQuotationController;
use App\Http\Controllers\Api\V1\AdminVehicleSalesOrderController;
use App\Http\Controllers\Api\V1\AgencyController;
use App\Http\Controllers\Api\V1\AgencyDriverOperationsController;
use App\Http\Controllers\Api\V1\AgencyNotificationController;
use App\Http\Controllers\Api\V1\AgencyOperationsController;
use App\Http\Controllers\Api\V1\AgencyStaffController;
use App\Http\Controllers\Api\V1\AgencyVehicleController;
use App\Http\Controllers\Api\V1\AgencyVehicleQuotationController;
use App\Http\Controllers\Api\V1\AgencyWorkspaceController;
use App\Http\Controllers\Api\V1\AgentApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DriverApplicationController;
use App\Http\Controllers\Api\V1\DriverOnlinePaymentController;
use App\Http\Controllers\Api\V1\DriverPortalController;
use App\Http\Controllers\Api\V1\LanguageController;
use App\Http\Controllers\Api\V1\ModuleController;
use App\Http\Controllers\Api\V1\OrganisationController;
use App\Http\Controllers\Api\V1\RegionController;
use App\Http\Controllers\Api\V1\WorkspaceMasterController;
use App\Http\Controllers\Api\V1\WorkspaceUserController;
use App\Http\Controllers\Api\V1\WorkspaceUserInvitationController;
use Illuminate\Support\Facades\Route;

// Accept callback URLs created before the Pesapal public base URL was corrected.
Route::get('pesapal/ipn/api/v1/pesapal/callback', [DriverOnlinePaymentController::class, 'callback']);
Route::post('v1/clickpesa/callback', [DriverOnlinePaymentController::class, 'clickPesaCallback'])
    ->name('api.v1.clickpesa.callback');
Route::get('v1/clickpesa/return', [DriverOnlinePaymentController::class, 'clickPesaReturn'])
    ->name('api.v1.clickpesa.return');

Route::prefix('v1')->group(function (): void {
    Route::get('languages', [LanguageController::class, 'publicLanguages']);
    Route::get('translations', [LanguageController::class, 'publicTranslations']);
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('driver/auth/login', [AuthController::class, 'driverLogin'])->middleware('throttle:6,1');
    Route::get('regions', [RegionController::class, 'index']);
    Route::get('public/workspace/modules', [ModuleController::class, 'workspaceIndex']);
    Route::get('districts', [RegionController::class, 'districts']);
    Route::post('agent-applications', [AgentApplicationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('api.v1.agent-applications.store');
    Route::post('driver-applications', [DriverApplicationController::class, 'storeSelfApplication'])
        ->middleware('throttle:6,1');
    Route::post('driver-enrollments/claim', [DriverApplicationController::class, 'claim'])
        ->middleware('throttle:6,1');
    Route::get('staff-enrollments/{code}', [WorkspaceUserInvitationController::class, 'show'])->middleware('throttle:10,1');
    Route::post('staff-enrollments/claim', [WorkspaceUserInvitationController::class, 'claim'])->middleware('throttle:6,1');
    Route::get('driver-registration/agencies', [AgencyController::class, 'driverRegistrationOptions']);

    Route::get('pesapal/callback', [DriverOnlinePaymentController::class, 'callback'])
        ->name('api.v1.pesapal.callback');
    Route::get('pesapal/cancel', [DriverOnlinePaymentController::class, 'cancel'])
        ->name('api.v1.pesapal.cancel');
    Route::match(['get', 'post'], 'pesapal/ipn', [DriverOnlinePaymentController::class, 'ipn'])
        ->name('api.v1.pesapal.ipn');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('workspace/modules', [ModuleController::class, 'workspaceIndex']);
        Route::put('auth/language', [LanguageController::class, 'updatePreference']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('organisation', [OrganisationController::class, 'show']);
        Route::get('admin/dashboard', [AdminDashboardController::class, 'index'])
            ->middleware('permission:manage_organisations');
        Route::get('admin/audit-events', [AdminAuditController::class, 'index'])
            ->middleware('permission:manage_organisations');
        Route::get('admin/audit-events/{id}', [AdminAuditController::class, 'show'])
            ->whereNumber('id')->middleware('permission:manage_organisations');
        Route::get('admin/reports/{type}', [AdminReportsController::class, 'screen'])
            ->whereIn('type', ['collections', 'arrears', 'agreements', 'agents', 'vehicles', 'drivers'])
            ->middleware('permission:manage_organisations');
        Route::get('admin/reports/collections', [AdminReportsController::class, 'collections'])
            ->middleware('permission:manage_organisations');
        Route::get('admin/reports/arrears', [AdminReportsController::class, 'arrears'])
            ->middleware('permission:manage_organisations');
        Route::get('admin/masters/{master}', [WorkspaceMasterController::class, 'index'])
            ->middleware('permission:manage_organisations');
        Route::post('admin/masters/{master}', [WorkspaceMasterController::class, 'store'])
            ->middleware('permission:manage_organisations');
        Route::patch('admin/masters/{master}/{id}', [WorkspaceMasterController::class, 'update'])
            ->whereNumber('id')->middleware('permission:manage_organisations');
        Route::get('admin/access-control', [AccessControlController::class, 'index'])
            ->middleware('permission:manage_organisations');
        Route::patch('admin/access-control/roles/{role}/permissions', [AccessControlController::class, 'update'])
            ->middleware('permission:manage_organisations');
        Route::get('admin/modules', [ModuleController::class, 'index'])->middleware('permission:manage_organisations');
        Route::post('admin/modules', [ModuleController::class, 'store'])->middleware('permission:manage_organisations');
        Route::patch('admin/modules/{module}', [ModuleController::class, 'update'])->middleware('permission:manage_organisations');
        Route::get('admin/languages', [LanguageController::class, 'adminIndex'])->middleware('permission:manage_organisations');
        Route::post('admin/languages', [LanguageController::class, 'storeLanguage'])->middleware('permission:manage_organisations');
        Route::patch('admin/languages/{language}', [LanguageController::class, 'updateLanguage'])->middleware('permission:manage_organisations');
        Route::put('admin/languages/{language}/default', [LanguageController::class, 'setDefault'])->middleware('permission:manage_organisations');
        Route::get('admin/translations', [LanguageController::class, 'translations'])->middleware('permission:manage_organisations');
        Route::post('admin/translations/scan', [LanguageController::class, 'scan'])->middleware('permission:manage_organisations');
        Route::patch('admin/translations/{translationKey}', [LanguageController::class, 'saveTranslations'])->middleware('permission:manage_organisations');
        Route::get('admin/notification-settings', [AdminNotificationSettingController::class, 'index'])
            ->middleware('permission:manage_organisations');
        Route::put('admin/notification-settings', [AdminNotificationSettingController::class, 'updateBulk'])
            ->middleware('permission:manage_organisations');
        Route::post('admin/notification-settings/reset', [AdminNotificationSettingController::class, 'resetDefaults'])
            ->middleware('permission:manage_organisations');
        Route::post('admin/notification-settings/{id}/test', [AdminNotificationSettingController::class, 'sendTest'])
            ->whereNumber('id')->middleware('permission:manage_organisations');

        Route::get('workspace/notifications', [AgencyNotificationController::class, 'index']);
        Route::post('workspace/notifications/read-all', [AgencyNotificationController::class, 'markAllAsRead']);
        Route::patch('workspace/notifications/{notificationId}/read', [AgencyNotificationController::class, 'markAsRead']);

        Route::get('workspace/dashboard', [AdminDashboardController::class, 'workspace']);
        Route::get('workspace/options', [AgencyOperationsController::class, 'options']);
        Route::get('workspace/driver-support-requests', [AgencyOperationsController::class, 'driverSupportRequests']);
        Route::get('workspace/driver-support-requests/{id}', [AgencyOperationsController::class, 'showDriverSupportRequest'])
            ->whereNumber('id')->name('api.v1.workspace.driver-support-requests.show');
        Route::get('workspace/driver-support-requests/{id}/photo', [AgencyOperationsController::class, 'driverSupportRequestPhoto'])
            ->whereNumber('id')->name('api.v1.workspace.driver-support-requests.photo');
        Route::post('workspace/driver-support-requests/{id}/close', [AgencyOperationsController::class, 'closeDriverSupportRequest'])
            ->whereNumber('id');
        Route::get('workspace/users/options', [WorkspaceUserController::class, 'options']);
        Route::post('workspace/users/invitations', [WorkspaceUserInvitationController::class, 'store']);
        Route::get('workspace/users', [WorkspaceUserController::class, 'index']);
        Route::post('workspace/users', [WorkspaceUserController::class, 'store']);
        Route::get('workspace/users/{id}/pdf', [WorkspaceUserController::class, 'pdf'])->whereNumber('id');
        Route::post('workspace/users/{id}/status', [WorkspaceUserController::class, 'status'])->whereNumber('id');
        Route::get('workspace/users/{id}', [WorkspaceUserController::class, 'show'])->whereNumber('id');
        Route::patch('workspace/users/{id}', [WorkspaceUserController::class, 'update'])->whereNumber('id');
        Route::get('workspace/{module}', [AgencyOperationsController::class, 'index']);
        Route::post('workspace/{module}', [AgencyOperationsController::class, 'store']);
        Route::get('workspace/{module}/{id}/pdf', [AgencyOperationsController::class, 'pdf'])->whereNumber('id');
        Route::post('workspace/{module}/{id}/status', [AgencyOperationsController::class, 'status'])->whereNumber('id');
        Route::get('workspace/{module}/{id}/attachment', [AgencyOperationsController::class, 'attachment'])
            ->whereNumber('id')
            ->name('api.v1.workspace.attachment');
        Route::get('workspace/{module}/{id}', [AgencyOperationsController::class, 'show'])->whereNumber('id');
        Route::patch('workspace/{module}/{id}', [AgencyOperationsController::class, 'update'])->whereNumber('id');

        Route::prefix('driver')->group(function (): void {
            Route::get('profile', [DriverPortalController::class, 'profile'])->middleware('permission:view_own_profile');
            Route::get('dashboard', [DriverPortalController::class, 'dashboard'])->middleware('permission:view_own_profile');
            Route::get('lease', [DriverPortalController::class, 'lease'])->middleware('permission:view_own_profile');
            Route::get('installments', [DriverPortalController::class, 'installments'])->middleware('permission:view_own_profile');
            Route::get('payments', [DriverPortalController::class, 'payments'])->middleware('permission:view_own_payment_history');
            Route::post('payments', [DriverPortalController::class, 'submitPayment'])->middleware('permission:submit_own_payment');
            Route::post('payments/pesapal', [DriverOnlinePaymentController::class, 'initiate'])->middleware('permission:submit_own_payment');
            Route::get('payments/pesapal/{payment}', [DriverOnlinePaymentController::class, 'status'])->middleware('permission:submit_own_payment');
            Route::post('payments/pesapal/{payment}/complete', [DriverOnlinePaymentController::class, 'complete'])->middleware('permission:submit_own_payment');
            Route::post('payments/online', [DriverOnlinePaymentController::class, 'initiate'])->middleware('permission:submit_own_payment');
            Route::get('payments/online/{payment}', [DriverOnlinePaymentController::class, 'status'])->middleware('permission:submit_own_payment');
            Route::post('payments/online/{payment}/complete', [DriverOnlinePaymentController::class, 'complete'])->middleware('permission:submit_own_payment');
            Route::get('alerts', [DriverPortalController::class, 'alerts'])->middleware('permission:view_own_profile');
            Route::get('support-categories', [DriverPortalController::class, 'supportCategories'])->middleware('permission:view_own_profile');
            Route::get('support-requests', [DriverPortalController::class, 'supportRequests'])->middleware('permission:view_own_profile');
            Route::post('support-requests', [DriverPortalController::class, 'storeSupportRequest'])->middleware('permission:view_own_profile');
            Route::get('support-requests/{supportRequest}/photo', [DriverPortalController::class, 'supportPhoto'])
                ->middleware('permission:view_own_profile')
                ->name('api.v1.driver.support-requests.photo');
        });

        Route::get('agency', [AgencyWorkspaceController::class, 'show'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/roles', [AgencyStaffController::class, 'roles'])
            ->middleware('permission:manage_agency_users');
        Route::get('agency/users', [AgencyStaffController::class, 'index'])
            ->middleware('permission:manage_agency_users');
        Route::post('agency/users', [AgencyStaffController::class, 'store'])
            ->middleware('permission:manage_agency_users');
        Route::patch('agency/users/{user}', [AgencyStaffController::class, 'update'])
            ->middleware('permission:manage_agency_users');
        Route::get('agency/vehicles', [AgencyVehicleController::class, 'index'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/vehicles/{vehicle}', [AgencyVehicleController::class, 'show'])
            ->middleware('permission:manage_drivers');
        Route::patch('agency/vehicles/{vehicle}', [AgencyVehicleController::class, 'update'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/vehicle-quotations', [AgencyVehicleQuotationController::class, 'index'])
            ->middleware('permission:manage_agency_users');
        Route::get('agency/vehicle-quotations/{quotation}', [AgencyVehicleQuotationController::class, 'show'])
            ->middleware('permission:manage_agency_users');
        Route::post('agency/vehicle-quotations/{quotation}/approve', [AgencyVehicleQuotationController::class, 'approve'])
            ->middleware('permission:manage_agency_users');
        Route::post('agency/vehicle-quotations/{quotation}/reject', [AgencyVehicleQuotationController::class, 'reject'])
            ->middleware('permission:manage_agency_users');
        Route::get('agency/drivers', [AgencyWorkspaceController::class, 'drivers'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/drivers/{driver}', [AgencyWorkspaceController::class, 'driver'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/driver-applications', [DriverApplicationController::class, 'agencyIndex'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/driver-applications/{application}/attachment', [DriverApplicationController::class, 'attachmentForAgency'])
            ->middleware('permission:manage_drivers')
            ->name('api.v1.driver-applications.agency-attachment');
        Route::post('agency/driver-applications/{application}/approve', [DriverApplicationController::class, 'approveForAgency'])
            ->middleware('permission:manage_drivers');
        Route::post('agency/driver-applications/{application}/reject', [DriverApplicationController::class, 'rejectForAgency'])
            ->middleware('permission:manage_drivers');
        Route::post('agency/driver-invitations', [DriverApplicationController::class, 'storeAgencyInvitation'])
            ->middleware('permission:manage_drivers');
        Route::post('agency/drivers/{driver}/lease', [AgencyDriverOperationsController::class, 'createLeaseForAgency'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/leases', [AgencyDriverOperationsController::class, 'leases'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/leases/{lease}', [AgencyDriverOperationsController::class, 'showLease'])
            ->middleware('permission:manage_drivers');
        Route::post('agency/leases/{lease}/complete', [AgencyDriverOperationsController::class, 'completeLease'])
            ->middleware('permission:manage_drivers');
        Route::get('agency/notifications', [AgencyNotificationController::class, 'index'])
            ->middleware('permission:manage_collections');
        Route::patch('agency/notifications/{notificationId}/read', [AgencyNotificationController::class, 'markAsRead'])
            ->middleware('permission:manage_collections');
        Route::get('agency/payments/pending', [AgencyDriverOperationsController::class, 'pendingPayments'])
            ->middleware('permission:manage_collections');
        Route::get('agency/installments/missed', [AgencyDriverOperationsController::class, 'missedInstallments'])
            ->middleware('permission:manage_collections');
        Route::post('agency/payments/{payment}/approve', [AgencyDriverOperationsController::class, 'approvePayment'])
            ->middleware('permission:manage_collections');
        Route::post('agency/payments/{payment}/reject', [AgencyDriverOperationsController::class, 'rejectPayment'])
            ->middleware('permission:manage_collections');
        Route::post('agency/drivers/{driver}/payments/record', [AgencyDriverOperationsController::class, 'recordCollectedPayment'])
            ->middleware('permission:manage_collections');
        Route::post('agency/drivers/{driver}/payments/online', [DriverOnlinePaymentController::class, 'initiateForAgency'])
            ->middleware('permission:manage_collections');
        Route::get('agency/payments/online/{payment}', [DriverOnlinePaymentController::class, 'status'])
            ->middleware('permission:manage_collections');
        Route::post('agency/payments/online/{payment}/complete', [DriverOnlinePaymentController::class, 'complete'])
            ->middleware('permission:manage_collections');
        Route::get('agency/driver-support-requests', [AgencyDriverOperationsController::class, 'supportRequests'])
            ->middleware('permission:manage_drivers')
            ->name('api.v1.agency.driver-support-requests.index');
        Route::get('agency/driver-support-requests/{supportRequest}/photo', [AgencyDriverOperationsController::class, 'supportRequestPhoto'])
            ->middleware('permission:manage_drivers')
            ->name('api.v1.agency.driver-support-requests.photo');
        Route::post('agency/driver-support-requests/{id}/close', [AgencyOperationsController::class, 'closeDriverSupportRequest'])
            ->whereNumber('id');

        Route::get('agencies', [AgencyController::class, 'index'])
            ->middleware('permission:manage_agencies');
        Route::get('agencies/{agency}', [AgencyController::class, 'show'])
            ->middleware('permission:manage_agencies');
        Route::get('agencies/{agency}/audit', [AdminAgencyManagementController::class, 'audit'])
            ->middleware('permission:manage_agencies');
        Route::get('agencies/{agency}/pdf', [AdminAgencyManagementController::class, 'pdf'])
            ->middleware('permission:manage_agencies');
        Route::get('agencies/{agency}/attachment', [AdminAgencyManagementController::class, 'attachment'])
            ->middleware('permission:manage_agencies')
            ->name('api.v1.agencies.attachment');
        Route::patch('agencies/{agency}', [AdminAgencyManagementController::class, 'update'])
            ->middleware('permission:manage_agencies');
        Route::patch('agencies/{agency}/status', [AdminAgencyManagementController::class, 'updateStatus'])
            ->middleware('permission:manage_agencies');
        Route::get('agencies/{agency}/owner', [AdminAgencyManagementController::class, 'owner'])
            ->middleware('permission:manage_agencies');
        Route::patch('agencies/{agency}/owner', [AdminAgencyManagementController::class, 'updateOwner'])
            ->middleware('permission:manage_agencies');
        Route::post('agencies/{agency}/owner/password', [AdminAgencyManagementController::class, 'resetOwnerPassword'])
            ->middleware('permission:manage_agencies');
        Route::post('agencies/{agency}/driver-invitations', [DriverApplicationController::class, 'storeSuperadminInvitation'])
            ->middleware('permission:manage_drivers');
        Route::post('admin/agencies/{agency}/drivers/{driver}/lease', [AgencyDriverOperationsController::class, 'createLeaseForSuperadmin'])
            ->middleware('permission:manage_drivers');
        Route::get('admin/vehicles', [AdminVehicleController::class, 'index'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicle-stock', [AdminVehicleController::class, 'stock'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/vehicles', [AdminVehicleController::class, 'store'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicle-quotations', [AdminVehicleQuotationController::class, 'index'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/vehicle-quotations', [AdminVehicleQuotationController::class, 'store'])
            ->middleware('permission:manage_agencies');
        Route::patch('admin/vehicle-quotations/{quotation}', [AdminVehicleQuotationController::class, 'update'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicle-quotations/{quotation}/attachment', [AdminVehicleQuotationController::class, 'attachment'])
            ->middleware('permission:manage_agencies')
            ->name('api.v1.admin.vehicle-quotations.attachment');
        Route::get('admin/vehicle-quotations/{quotation}/pdf', [AdminVehicleQuotationController::class, 'pdf'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicle-quotations/{quotation}', [AdminVehicleQuotationController::class, 'show'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/vehicle-quotations/{quotation}/send', [AdminVehicleQuotationController::class, 'send'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/vehicle-quotations/{quotation}/cancel', [AdminVehicleQuotationController::class, 'cancel'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/vehicles/{vehicle}/return', [AdminVehicleController::class, 'returnToInventory'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicles/{vehicle}', [AdminVehicleController::class, 'show'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicles/{vehicle}/attachment', [AdminVehicleController::class, 'attachment'])
            ->middleware('permission:manage_agencies')
            ->name('api.v1.admin.vehicles.attachment');
        Route::get('admin/vehicles/{vehicle}/pdf', [AdminVehicleController::class, 'pdf'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicles/{vehicle}/gallery/{file}', [AdminVehicleController::class, 'galleryItem'])
            ->middleware('permission:manage_agencies')
            ->name('api.v1.admin.vehicles.gallery-item');
        Route::patch('admin/vehicles/{vehicle}', [AdminVehicleController::class, 'update'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicle-sales-orders', [AdminVehicleSalesOrderController::class, 'index'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicle-sales-orders/{salesOrder}', [AdminVehicleSalesOrderController::class, 'show'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/vehicle-sales-orders', [AdminVehicleSalesOrderController::class, 'store'])
            ->middleware('permission:manage_agencies');
        Route::patch('admin/vehicle-sales-orders/{salesOrder}', [AdminVehicleSalesOrderController::class, 'update'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/vehicle-sales-orders/{salesOrder}/complete', [AdminVehicleSalesOrderController::class, 'complete'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/vehicle-sales-orders/{salesOrder}/cancel', [AdminVehicleSalesOrderController::class, 'cancel'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/vehicle-sales-orders/{salesOrder}/attachment', [AdminVehicleSalesOrderController::class, 'attachment'])
            ->middleware('permission:manage_agencies')
            ->name('api.v1.admin.vehicle-sales-orders.attachment');
        Route::get('admin/vehicle-sales-orders/{salesOrder}/pdf', [AdminVehicleSalesOrderController::class, 'pdf'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/invoices', [AdminInvoiceController::class, 'index'])
            ->middleware('permission:manage_agencies');
        Route::post('admin/invoices', [AdminInvoiceController::class, 'store'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/invoices/{invoice}', [AdminInvoiceController::class, 'show'])
            ->middleware('permission:manage_agencies');
        Route::patch('admin/invoices/{invoice}', [AdminInvoiceController::class, 'update'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/invoices/{invoice}/attachment', [AdminInvoiceController::class, 'attachment'])
            ->middleware('permission:manage_agencies')
            ->name('api.v1.admin.invoices.attachment');
        Route::get('admin/invoices/{invoice}/pdf', [AdminInvoiceController::class, 'pdf'])
            ->middleware('permission:manage_agencies');
        Route::get('admin/driver-applications', [DriverApplicationController::class, 'superadminIndex'])
            ->middleware('permission:manage_drivers');
        Route::get('admin/driver-applications/{application}/attachment', [DriverApplicationController::class, 'attachmentForSuperadmin'])
            ->middleware('permission:manage_drivers')
            ->name('api.v1.driver-applications.admin-attachment');
        Route::post('admin/driver-applications/{application}/approve', [DriverApplicationController::class, 'approveForSuperadmin'])
            ->middleware('permission:manage_drivers');
        Route::post('admin/driver-applications/{application}/reject', [DriverApplicationController::class, 'rejectForSuperadmin'])
            ->middleware('permission:manage_drivers');
        Route::prefix('agent-applications')
            ->name('api.v1.agent-applications.')
            ->middleware('permission:review_applications')
            ->group(function (): void {
                Route::get('/', [AgentApplicationController::class, 'index'])->name('index');
                Route::get('{application}/pdf', [AgentApplicationController::class, 'pdf'])->name('pdf');
                Route::get('{application}/audit', [AgentApplicationController::class, 'audit'])->name('audit');
                Route::get('{application}', [AgentApplicationController::class, 'show'])->name('show');
                Route::get('{application}/attachment', [AgentApplicationController::class, 'attachment'])->name('attachment');
                Route::post('{application}/approve', [AgentApplicationController::class, 'approve'])->name('approve');
                Route::post('{application}/reject', [AgentApplicationController::class, 'reject'])->name('reject');
            });
    });
});
