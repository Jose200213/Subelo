<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationDropdown extends Component
{
    public $unreadCount = 0;

    public function render()
    {
        $user = Auth::user();

        // Las 5 últimas sin leer se pasan a la vista y no se guardan como propiedad:
        // así cada sondeo (10 s, por pestaña) no rehidrata los modelos del anterior con
        // otra consulta ni los manda al navegador. Las dos usan el índice de no leídas.
        $notifications = $user->unreadNotifications()
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
        $this->unreadCount = $user->unreadNotifications()->count();

        // El total se calcula aquí y no en la vista (las vistas no consultan la BD)
        return view('livewire.notification-dropdown', [
            'notifications' => $notifications,
            'totalCount' => $user->notifications()->count(),
        ]);
    }
}
