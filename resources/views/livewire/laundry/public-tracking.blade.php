@php
    $statuses = ['pending', 'processing', 'ready', 'completed'];
    $currentIndex = array_search($order->status, $statuses);
    $isCancelled = $order->status === 'cancelled';
    if ($currentIndex === false && $order->status === 'in_progress') {
        $currentIndex = 1;
    }
    if ($currentIndex === false && !$isCancelled) {
        $currentIndex = 0;
    }

    $statusIcons = ['schedule', 'local_laundry_service', 'inventory_2', 'check_circle'];
    $statusLabels = ['Diterima', 'Dikerjakan', 'Siap Diambil', 'Selesai'];
    $statusFullLabels = [
        'Pesanan Diterima',
        'Sedang Dikerjakan',
        $order->delivery_type === 'delivery' ? 'Siap Diantar' : 'Siap Diambil',
        'Pesanan Selesai',
    ];
    $statusDescriptions = [
        'Diterima pada ' . $order->created_at->translatedFormat('d M Y, H:i'),
        'Tim kami sedang merawat barang kesayangan Anda dengan teliti.',
        $order->delivery_type === 'delivery'
            ? 'Pesanan selesai dirawat & siap untuk diantar ke alamat Anda.'
            : 'Pesanan selesai dirawat & sudah bisa diambil di toko pada jam buka.',
        'Terima kasih telah mempercayakan perawatan barang Anda kepada kami!',
    ];

    $latestEstimate = $order->items->max('date_estimated_done');
    $hasPromo = $order->promo && $order->promo->type === 'percentage' && $order->promo->discount_percent > 0;

    $storeName    = $merchantSetting?->store_name ?: ($order->user->store_name ?? $order->user->name ?? 'Clean Lab');
    $storeAddress = $merchantSetting?->store_address ?: ($order->user->business_address ?? 'Apartement Menara Cawang, Jakarta Timur');
    $storeStatus  = $merchantSetting->store_status ?? 'open';
    $operatingHours = 'Senin - Sabtu, 10.00 - 19.00 WIB';

    $websiteCfg = $merchantSetting ? $merchantSetting->getWebsiteConfigWithDefaults() : \App\Models\LaundryMerchantSetting::defaultWebsiteConfig();
    $waNumber   = preg_replace('/[^0-9]/', '', $websiteCfg['whatsapp_number'] ?? '6285139763366');
    $waLink     = "https://wa.me/{$waNumber}?text=" . rawurlencode("Halo {$storeName}, saya ingin menanyakan pesanan dengan No. Nota #{$order->order_code}.");
    $mapsLink   = $websiteCfg['google_maps_link'] ?? 'https://maps.app.goo.gl/7KEhxvXJmQnWpAbz6';

    $logoSrc = $order->user->profile_photo
        ? storage_url($order->user->profile_photo)
        : cleanlab_asset_src($websiteCfg['logo_path'] ?? null, 'logo.jpg');

    $storeStatusLabels = [
        'open'       => 'Toko Buka',
        'closed'     => 'Toko Tutup',
        'unattended' => 'Tidak Ada Penjaga',
    ];
    $storeBadgeStyle = match ($storeStatus) {
        'closed'     => 'background: rgba(239, 68, 68, 0.22); color: #fecaca; border: 1px solid rgba(248, 113, 113, 0.45);',
        'unattended' => 'background: rgba(245, 158, 11, 0.22); color: #fde68a; border: 1px solid rgba(251, 191, 36, 0.45);',
        default      => 'background: rgba(16, 185, 129, 0.22); color: #a7f3d0; border: 1px solid rgba(52, 211, 153, 0.45);',
    };
    $storeDotColor = match ($storeStatus) {
        'closed'     => '#f87171',
        'unattended' => '#fbbf24',
        default      => '#34d399',
    };
@endphp

<div class="cl-track-wrap" x-data="{ showPhotos: true, lightboxUrl: null, copied: false }">
    <style>
        .cl-track-wrap {
            width: 100%;
            max-width: 520px;
            margin: 12px auto 32px;
            font-family: 'Plus Jakarta Sans', 'Public Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .cl-track-card {
            background: #ffffff;
            border-radius: 28px;
            box-shadow: 0 24px 55px -16px rgba(9, 20, 38, 0.18), 0 4px 14px -2px rgba(9, 20, 38, 0.06);
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.85);
        }
        .cl-track-hero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(145deg, #071224 0%, #0d2342 52%, #006c49 100%);
            padding: 32px 22px 62px;
            text-align: center;
            color: #ffffff;
        }
        .cl-track-orb-1 {
            position: absolute;
            top: -60px;
            right: -40px;
            width: 220px;
            height: 220px;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(52, 211, 153, 0.28) 0%, rgba(52, 211, 153, 0) 70%);
            pointer-events: none;
        }
        .cl-track-orb-2 {
            position: absolute;
            bottom: -70px;
            left: -50px;
            width: 200px;
            height: 200px;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.22) 0%, rgba(56, 189, 248, 0) 70%);
            pointer-events: none;
        }
        .cl-track-logo {
            width: 82px;
            height: 82px;
            margin: 0 auto 14px;
            border-radius: 22px;
            background: #ffffff;
            padding: 6px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.25);
            border: 2px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .cl-track-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 14px;
        }
        .cl-track-pills {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 14px;
        }
        .cl-track-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            backdrop-filter: blur(8px);
        }
        .cl-track-hours-pill {
            background: rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .cl-track-ticket-wrap {
            position: relative;
            z-index: 20;
            padding: 0 18px;
            margin-top: -36px;
        }
        .cl-track-ticket {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 14px 30px -8px rgba(15, 23, 42, 0.14);
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: stretch;
            overflow: hidden;
        }
        .cl-track-ticket-left {
            flex: 1;
            min-width: 0;
            padding: 14px 16px;
            border-right: 1px dashed #e2e8f0;
        }
        .cl-track-ticket-right {
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .cl-track-body {
            padding: 22px 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .cl-track-section-title {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 12px;
        }
        .cl-track-status-banner {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 14px;
            background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
            border: 1px solid #a7f3d0;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .cl-track-pulse-ring {
            animation: clTrackPulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes clTrackPulse {
            0%, 100% { box-shadow: 0 0 0 4px #d1fae5, 0 8px 18px rgba(16, 185, 129, 0.3); }
            50% { box-shadow: 0 0 0 8px rgba(209, 250, 229, 0.55), 0 8px 18px rgba(16, 185, 129, 0.4); }
        }
        .cl-track-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 11px 14px;
            border-radius: 14px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .cl-track-btn:active {
            transform: scale(0.98);
        }
    </style>

    <div class="cl-track-card">

        {{-- ===== HERO HEADER ===== --}}
        <div class="cl-track-hero">
            @if($merchantSetting?->header_bg_image)
                <div style="position: absolute; inset: 0;">
                    <img src="{{ storage_url($merchantSetting->header_bg_image) }}" alt="BG" style="width: 100%; height: 100%; object-fit: cover;">
                    <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(7,18,36,0.68) 0%, rgba(7,18,36,0.88) 100%);"></div>
                </div>
            @else
                <div class="cl-track-orb-1"></div>
                <div class="cl-track-orb-2"></div>
            @endif

            <div style="position: relative; z-index: 10;">
                <div class="cl-track-logo">
                    @if($logoSrc)
                        <img src="{{ $logoSrc }}" alt="{{ $storeName }}">
                    @else
                        <span class="material-symbols-outlined" style="font-size: 38px; color: #091426;">local_laundry_service</span>
                    @endif
                </div>

                <h1 style="font-size: 24px; font-weight: 800; letter-spacing: -0.02em; margin: 0; color: #ffffff;">
                    {{ $storeName }}
                </h1>

                @if($storeAddress)
                    <p style="font-size: 12px; color: rgba(255,255,255,0.78); max-width: 310px; margin: 4px auto 0; line-height: 1.45;">
                        {{ $storeAddress }}
                    </p>
                @endif

                {{-- Live Store Status & Operating Hours Pills --}}
                <div class="cl-track-pills">
                    <span class="cl-track-pill" style="{{ $storeBadgeStyle }}">
                        <span style="width: 8px; height: 8px; border-radius: 9999px; background-color: {{ $storeDotColor }}; display: inline-block;"></span>
                        {{ $storeStatusLabels[$storeStatus] ?? 'Toko Buka' }}
                    </span>

                    <span class="cl-track-pill cl-track-hours-pill">
                        <span class="material-symbols-outlined" style="font-size: 14px; color: #34d399;">schedule</span>
                        {{ $operatingHours }}
                    </span>
                </div>
            </div>
        </div>

        {{-- ===== FLOATING ORDER TICKET (NEVER CLIPPED) ===== --}}
        <div class="cl-track-ticket-wrap">
            <div class="cl-track-ticket">
                <div class="cl-track-ticket-left">
                    <span style="display: block; font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #94a3b8;">
                        No. Nota
                    </span>
                    <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                        <span style="font-size: 16px; font-weight: 800; color: #0f172a; letter-spacing: -0.01em; word-break: break-all;">
                            {{ $order->order_code }}
                        </span>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText('{{ $order->order_code }}'); copied = true; setTimeout(() => copied = false, 1800)"
                            style="background: #f1f5f9; border: none; border-radius: 6px; padding: 3px 6px; cursor: pointer; color: #475569; display: inline-flex; align-items: center;"
                            title="Salin No. Nota"
                        >
                            <span class="material-symbols-outlined" style="font-size: 13px;" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                        </button>
                    </div>
                </div>
                <div class="cl-track-ticket-right">
                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 9999px; font-size: 11px; font-weight: 800; white-space: nowrap; {{ $order->payment_status === 'paid' ? 'background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;' : 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;' }}">
                        <span class="material-symbols-outlined" style="font-size: 15px;">{{ $order->payment_status === 'paid' ? 'verified' : 'pending' }}</span>
                        {{ $order->payment_status === 'paid' ? 'LUNAS' : 'BELUM LUNAS' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- ===== MAIN CONTENT ===== --}}
        <div class="cl-track-body">

            {{-- ===== STATUS TIMELINE ===== --}}
            <div>
                <div class="cl-track-section-title">
                    <span class="material-symbols-outlined" style="font-size: 16px; color: #059669;">timeline</span>
                    Status Pesanan
                </div>

                @if($isCancelled)
                    <div style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 16px;">
                        <div style="width: 40px; height: 40px; border-radius: 9999px; background: #ef4444; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <span class="material-symbols-outlined" style="font-size: 20px;">cancel</span>
                        </div>
                        <div>
                            <p style="font-weight: 800; color: #b91c1c; font-size: 14px; margin: 0;">Pesanan Dibatalkan</p>
                            <p style="font-size: 12px; color: #dc2626; margin: 2px 0 0;">Pesanan ini telah dibatalkan oleh toko.</p>
                        </div>
                    </div>
                @else
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 4px 0;">
                        @foreach($statuses as $idx => $status)
                            @php
                                $isActive = $currentIndex >= $idx;
                                $isCurrent = $currentIndex === $idx;
                            @endphp
                            <div style="flex: 1; position: relative; display: flex; flex-direction: column; align-items: center; text-align: center;">
                                {{-- Connector line --}}
                                @if($idx > 0)
                                    <div style="position: absolute; top: 20px; right: 50%; width: 100%; height: 3px; border-radius: 9999px; background-color: {{ $isActive ? '#10b981' : '#e2e8f0' }}; z-index: 0;"></div>
                                @endif

                                {{-- Step Circle --}}
                                <div class="{{ $isCurrent ? 'cl-track-pulse-ring' : '' }}"
                                     style="position: relative; z-index: 10; width: 42px; height: 42px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease;
                                     {{ $isCurrent ? 'background: linear-gradient(135deg, #10b981, #059669); transform: scale(1.08);' : ($isActive ? 'background: #34d399;' : 'background: #f1f5f9; border: 1px solid #e2e8f0;') }}">
                                    <span class="material-symbols-outlined" style="font-size: 20px; color: {{ ($isCurrent || $isActive) ? '#ffffff' : '#94a3b8' }};">{{ $statusIcons[$idx] }}</span>
                                </div>

                                {{-- Step Label --}}
                                <p style="margin: 8px 0 0; font-size: 11px; font-weight: {{ $isCurrent ? '800' : '600' }}; line-height: 1.25; padding: 0 2px; color: {{ $isCurrent ? '#047857' : ($isActive ? '#334155' : '#94a3b8') }};">
                                    {{ $statusLabels[$idx] }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    {{-- Current Step Callout Banner --}}
                    <div class="cl-track-status-banner">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: #059669; flex-shrink: 0; margin-top: 1px;">
                            {{ $statusIcons[$currentIndex] ?? 'info' }}
                        </span>
                        <div>
                            <p style="font-size: 13px; font-weight: 800; color: #065f46; margin: 0;">
                                {{ $statusFullLabels[$currentIndex] ?? 'Status Pesanan' }}
                            </p>
                            <p style="font-size: 12px; color: #047857; margin: 2px 0 0; line-height: 1.4;">
                                {{ $statusDescriptions[$currentIndex] ?? '' }}
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            {{-- ===== CUSTOMER & KEY DATES ===== --}}
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 12px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px;">
                    <div style="width: 40px; height: 40px; border-radius: 12px; background: #e2e8f0; color: #475569; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <span class="material-symbols-outlined" style="font-size: 20px;">person</span>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <p style="font-weight: 800; color: #0f172a; font-size: 14px; margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            {{ $order->customer_name }}
                        </p>
                        <p style="font-size: 12px; color: #64748b; margin: 2px 0 0;">
                            {{ $order->customer_phone ?? '-' }}
                        </p>
                    </div>
                    <div style="text-align: right; flex-shrink: 0;">
                        <span style="display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; border-radius: 10px; font-size: 11px; font-weight: 700; {{ $order->delivery_type === 'delivery' ? 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;' : 'background: #ffffff; color: #334155; border: 1px solid #e2e8f0;' }}">
                            <span class="material-symbols-outlined" style="font-size: 14px;">{{ $order->delivery_type === 'delivery' ? 'local_shipping' : 'storefront' }}</span>
                            {{ $order->delivery_type === 'delivery' ? 'Delivery' : 'Pick Up' }}
                        </span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 14px; padding: 12px;">
                        <div style="display: flex; align-items: center; gap: 5px; margin-bottom: 4px;">
                            <span class="material-symbols-outlined" style="font-size: 15px; color: #0284c7;">calendar_today</span>
                            <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #0369a1;">Tgl Terima</span>
                        </div>
                        <p style="font-weight: 800; color: #0c4a6e; font-size: 13px; margin: 0;">{{ $order->created_at->translatedFormat('d M Y') }}</p>
                    </div>
                    <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 14px; padding: 12px;">
                        <div style="display: flex; align-items: center; gap: 5px; margin-bottom: 4px;">
                            <span class="material-symbols-outlined" style="font-size: 15px; color: #d97706;">event_available</span>
                            <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #b45309;">Est. Selesai</span>
                        </div>
                        <p style="font-weight: 800; color: #78350f; font-size: 13px; margin: 0;">{{ $latestEstimate ? \Carbon\Carbon::parse($latestEstimate)->translatedFormat('d M Y') : '-' }}</p>
                    </div>
                </div>
            </div>

            {{-- ===== ORDER ITEMS ===== --}}
            <div>
                <div class="cl-track-section-title">
                    <span class="material-symbols-outlined" style="font-size: 16px; color: #059669;">receipt_long</span>
                    Detail Pesanan ({{ $order->items->count() }} item)
                </div>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
                    @foreach($order->items as $idx => $item)
                        @php
                            $qty      = (float) ($item->qty ?? 1);
                            $qtyLabel = ($qty == (int) $qty) ? (int) $qty : number_format($qty, 2);
                            $origAmt  = (float) $item->item_subtotal;
                            $finalAmt = (float) $item->final_price;
                        @endphp
                        <div style="display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; {{ $idx > 0 ? 'border-top: 1px solid #e2e8f0;' : '' }} {{ $item->is_free ? 'background: #ecfdf5;' : '' }}">
                            <div style="width: 28px; height: 28px; border-radius: 8px; background: #ffffff; border: 1px solid #cbd5e1; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800; color: #475569; flex-shrink: 0; margin-top: 2px;">
                                {{ $qtyLabel }}x
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <p style="font-weight: 700; color: #0f172a; font-size: 13px; margin: 0; line-height: 1.35;">
                                    {{ $item->service_name_snapshot }}
                                </p>
                                @if($item->treatment)
                                    <p style="font-size: 11px; color: #64748b; margin: 2px 0 0;">{{ $item->treatment }}</p>
                                @endif
                                <p style="font-size: 10px; color: #94a3b8; margin: 4px 0 0; display: inline-flex; align-items: center; gap: 3px;">
                                    <span class="material-symbols-outlined" style="font-size: 12px;">date_range</span>
                                    {{ \Carbon\Carbon::parse($item->date_in)->format('d/m') }} → {{ \Carbon\Carbon::parse($item->date_estimated_done)->format('d/m/Y') }}
                                </p>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                @if($item->is_free)
                                    <span style="font-size: 10px; color: #94a3b8; text-decoration: line-through; display: block;">Rp{{ number_format($origAmt, 0, ',', '.') }}</span>
                                    <span style="display: inline-block; font-size: 11px; font-weight: 800; color: #047857; background: #d1fae5; padding: 2px 8px; border-radius: 6px; margin-top: 2px;">GRATIS</span>
                                @elseif($finalAmt < $origAmt)
                                    <span style="font-size: 10px; color: #94a3b8; text-decoration: line-through; display: block;">Rp{{ number_format($origAmt, 0, ',', '.') }}</span>
                                    <span style="font-weight: 800; color: #047857; font-size: 13px;">Rp{{ number_format($finalAmt, 0, ',', '.') }}</span>
                                @else
                                    <span style="font-weight: 800; color: #0f172a; font-size: 13px;">Rp{{ number_format($origAmt, 0, ',', '.') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Pricing Summary --}}
                <div style="margin-top: 12px; padding: 12px 14px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; color: #64748b;">
                        <span>Subtotal</span>
                        <span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($order->discount_amount > 0)
                        <div style="display: flex; justify-content: space-between; font-size: 13px; color: #059669; font-weight: 700;">
                            <span style="display: inline-flex; align-items: center; gap: 4px;">
                                <span class="material-symbols-outlined" style="font-size: 15px;">sell</span>
                                {{ $order->promo ? $order->promo->name : 'Diskon' }}{{ $hasPromo ? ' (' . intval($order->promo->discount_percent) . '%)' : '' }}
                            </span>
                            <span>-Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 8px; margin-top: 2px; border-top: 1px dashed #cbd5e1;">
                        <span style="font-weight: 800; color: #0f172a; font-size: 14px;">Total Tagihan</span>
                        <div style="text-align: right;">
                            @if($order->discount_amount > 0 && $order->subtotal > $order->total_amount)
                                <span style="font-size: 11px; color: #94a3b8; text-decoration: line-through; margin-right: 6px;">Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span>
                            @endif
                            <span style="font-size: 19px; font-weight: 800; color: #091426;">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===== CONDITION PHOTOS ===== --}}
            @if($order->photo_before || $order->photo_after)
                <div>
                    <button
                        type="button"
                        @click="showPhotos = !showPhotos"
                        style="width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; cursor: pointer;"
                    >
                        <span style="display: inline-flex; align-items: center; gap: 8px; font-size: 11px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #475569;">
                            <span class="material-symbols-outlined" style="font-size: 16px; color: #059669;">photo_camera</span>
                            Foto Kondisi Barang
                        </span>
                        <span class="material-symbols-outlined" style="color: #64748b; font-size: 20px; transition: transform 0.2s;" :style="showPhotos ? 'transform: rotate(180deg)' : ''">expand_more</span>
                    </button>

                    <div x-show="showPhotos" x-transition style="margin-top: 10px; display: grid; grid-template-columns: {{ ($order->photo_before && $order->photo_after) ? '1fr 1fr' : '1fr' }}; gap: 10px;">
                        @if($order->photo_before)
                            <div style="position: relative; border-radius: 14px; overflow: hidden; border: 1px solid #e2e8f0; cursor: pointer;" @click="lightboxUrl = '{{ storage_url($order->photo_before) }}'">
                                <span style="position: absolute; top: 8px; left: 8px; z-index: 10; background: rgba(15, 23, 42, 0.72); color: #ffffff; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; padding: 3px 8px; border-radius: 8px;">Before</span>
                                <img src="{{ storage_url($order->photo_before) }}" alt="Kondisi Sebelum" style="width: 100%; aspect-ratio: 1 / 1; object-fit: cover; display: block;">
                            </div>
                        @endif
                        @if($order->photo_after)
                            <div style="position: relative; border-radius: 14px; overflow: hidden; border: 1px solid #a7f3d0; cursor: pointer;" @click="lightboxUrl = '{{ storage_url($order->photo_after) }}'">
                                <span style="position: absolute; top: 8px; left: 8px; z-index: 10; background: rgba(5, 150, 105, 0.88); color: #ffffff; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; padding: 3px 8px; border-radius: 8px;">After</span>
                                <img src="{{ storage_url($order->photo_after) }}" alt="Kondisi Sesudah" style="width: 100%; aspect-ratio: 1 / 1; object-fit: cover; display: block;">
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- ===== QR CODE PAYMENT ===== --}}
            @if($merchantSetting?->qr_code_path)
                <div style="background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%); border: 1px solid #bfdbfe; border-radius: 18px; padding: 18px; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 6px; margin-bottom: 12px;">
                        <span class="material-symbols-outlined" style="color: #2563eb; font-size: 20px;">qr_code_2</span>
                        <h3 style="font-weight: 800; color: #0f172a; font-size: 14px; margin: 0;">
                            {{ $order->payment_status === 'paid' ? 'QR Code Pembayaran' : 'Scan QRIS untuk Pembayaran' }}
                        </h3>
                    </div>
                    <div style="display: inline-block; background: #ffffff; padding: 12px; border-radius: 18px; box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08); border: 1px solid #e2e8f0;">
                        <img src="{{ storage_url($merchantSetting->qr_code_path) }}" alt="QR Code Pembayaran" style="width: 176px; height: 176px; object-fit: contain; display: block;">
                    </div>
                    @if($merchantSetting->payment_notes)
                        <p style="margin: 12px 0 0; font-size: 12px; color: #334155; background: rgba(255,255,255,0.8); border-radius: 10px; padding: 8px 12px; border: 1px solid #dbeafe; line-height: 1.45;">
                            {{ $merchantSetting->payment_notes }}
                        </p>
                    @endif
                </div>
            @endif

            {{-- ===== NOTES ===== --}}
            @if($order->notes)
                <div style="display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 14px;">
                    <span class="material-symbols-outlined" style="color: #d97706; font-size: 18px; flex-shrink: 0; margin-top: 2px;">sticky_note_2</span>
                    <div>
                        <p style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #b45309; margin: 0 0 2px;">Catatan Pesanan</p>
                        <p style="font-size: 13px; color: #78350f; margin: 0; line-height: 1.45;">{{ $order->notes }}</p>
                    </div>
                </div>
            @endif

            {{-- ===== JAM BUKA & KONTAK TOKO ===== --}}
            <div style="background: #091426; color: #ffffff; border-radius: 20px; padding: 18px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 14px;">
                    <div style="width: 38px; height: 38px; border-radius: 12px; background: rgba(16, 185, 129, 0.2); border: 1px solid rgba(52, 211, 153, 0.35); color: #34d399; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <span class="material-symbols-outlined" style="font-size: 20px;">schedule</span>
                    </div>
                    <div>
                        <p style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; margin: 0;">Jam Operasional Toko</p>
                        <p style="font-size: 14px; font-weight: 800; color: #ffffff; margin: 2px 0 0;">{{ $operatingHours }}</p>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="cl-track-btn" style="background: #10b981; color: #052e16;">
                        <span class="material-symbols-outlined" style="font-size: 17px;">chat</span>
                        Chat WhatsApp
                    </a>
                    <a href="{{ $mapsLink }}" target="_blank" rel="noopener noreferrer" class="cl-track-btn" style="background: rgba(255,255,255,0.12); color: #ffffff; border: 1px solid rgba(255,255,255,0.18);">
                        <span class="material-symbols-outlined" style="font-size: 17px; color: #38bdf8;">location_on</span>
                        Lokasi Maps
                    </a>
                </div>

                {{-- Social Media Links --}}
                <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.12);">
                    <p style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; margin: 0 0 10px; text-align: center;">
                        Ikuti Sosial Media Kami
                    </p>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <a href="https://www.instagram.com/p/DgB9Tsoh8u5/" target="_blank" rel="noopener noreferrer" class="cl-track-btn"
                           style="background: linear-gradient(135deg, rgba(225, 48, 108, 0.22), rgba(247, 119, 55, 0.22)); color: #fbcfe8; border: 1px solid rgba(244, 114, 182, 0.35);">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                                <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                            </svg>
                            <span>Instagram</span>
                        </a>
                        <a href="https://www.tiktok.com/@clean_lab77" target="_blank" rel="noopener noreferrer" class="cl-track-btn"
                           style="background: rgba(255, 255, 255, 0.08); color: #f8fafc; border: 1px solid rgba(255, 255, 255, 0.2);">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink: 0;">
                                <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/>
                            </svg>
                            <span>TikTok</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        {{-- ===== FOOTER ===== --}}
        <div style="background: #f8fafc; padding: 14px 20px; border-top: 1px solid #e2e8f0; text-align: center;">
            <p style="font-size: 11px; color: #94a3b8; font-weight: 600; margin: 0;">
                &copy; {{ date('Y') }} {{ $storeName }} &middot; {{ $operatingHours }}
            </p>
        </div>

    </div>

    {{-- Photo Lightbox Modal --}}
    <div x-show="lightboxUrl" x-cloak @click="lightboxUrl = null"
         style="position: fixed; inset: 0; z-index: 100; background: rgba(7, 18, 36, 0.88); backdrop-filter: blur(6px); display: flex; align-items: center; justify-content: center; padding: 16px;">
        <div style="position: relative; max-width: 90vw; max-height: 85vh;">
            <button type="button" @click="lightboxUrl = null"
                    style="position: absolute; top: -14px; right: -14px; width: 36px; height: 36px; border-radius: 9999px; background: #ffffff; color: #0f172a; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.3); cursor: pointer; display: flex; align-items: center; justify-content: center;">
                <span class="material-symbols-outlined" style="font-size: 20px;">close</span>
            </button>
            <img :src="lightboxUrl" alt="Preview" style="max-width: 90vw; max-height: 85vh; border-radius: 16px; object-fit: contain; display: block;">
        </div>
    </div>
</div>
