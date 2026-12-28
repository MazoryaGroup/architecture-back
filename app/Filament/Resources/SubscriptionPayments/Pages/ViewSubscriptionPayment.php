<?php

namespace App\Filament\Resources\SubscriptionPayments\Pages;

use App\Filament\Resources\SubscriptionPayments\SubscriptionPaymentResource;
use App\Models\User;
use App\Services\Billing\ManualPaymentRecoveryService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Throwable;

class ViewSubscriptionPayment extends ViewRecord
{
    protected static string $resource =
        SubscriptionPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [

            Action::make('retryRecovery')

                ->label('Retry Recovery')

                ->icon('heroicon-o-arrow-path')

                ->color('warning')

                ->visible(function (): bool {

                    $admin = Filament::auth()->user();

                    $payment = $this->getRecord();

                    return $admin instanceof User

                        && $admin->role === 'admin'

                        && (bool) $admin->is_active

                        && $payment->recovery_status
                        === 'manual_review'

                        && filled($payment->authority);
                })

                ->requiresConfirmation()

                ->modalHeading('Retry payment recovery')

                ->modalDescription(
                    'Queue one additional verification attempt. '
                    . 'This action does not create a payment '
                    . 'or manually approve a transaction.'
                )

                ->action(function (): void {

                    $admin = Filament::auth()->user();

                    abort_unless(
                        $admin instanceof User

                        && $admin->role === 'admin'

                        && (bool) $admin->is_active,

                        403
                    );

                    try {

                        $queued = app(
                            ManualPaymentRecoveryService::class
                        )->queueRetry(
                            (int) $this->getRecord()->getKey(),
                            $admin
                        );

                    } catch (Throwable $exception) {

                        $queued = false;
                    }

                    if (!$queued) {

                        Notification::make()

                            ->title('Recovery could not be queued')

                            ->body(
                                'Check the payment status '
                                . 'and retry cooldown.'
                            )

                            ->warning()

                            ->send();

                        return;
                    }

                    Notification::make()

                        ->title('Recovery queued')

                        ->body(
                            'The payment will be checked during '
                            . 'the next enabled recovery run.'
                        )

                        ->success()

                        ->send();

                    $this->getRecord()->refresh();
                }),

        ];
    }
}
