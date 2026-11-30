<span class="badge-status badge-{{ $status }}">{{ \App\Models\Booking::STATUS_LABEL[$status] ?? ucfirst($status) }}</span>
