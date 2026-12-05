<div>
    {{-- Leaflet local assets loaded dynamically --}}
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}" />
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>

    {{-- confirmDelete = the id of the address whose delete dialog is open --}}
    <section x-data="{ confirmDelete: null }" class="rounded-(--portal-radius) bg-white dark:bg-gray-900 p-4 shadow-(--portal-shadow) lg:p-6">
        <div class="mb-4 flex items-center gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">آدرس‌های من</h2>
                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">لیست آدرس‌های ثبت شده جهت ارسال سفارشات</p>
            </div>
            <button type="button" wire:click="openAddForm" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-full bg-(--portal-primary) px-5 text-xs font-semibold text-(--portal-on-primary) outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2">
                <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                افزودن آدرس جدید
            </button>
        </div>

        @if(count($addresses) === 0)
            <x-portal.empty-state class="py-12 gap-2" title="هنوز آدرسی ثبت نکرده‌اید." icon="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z">
                برای ثبت سفارش آسان‌تر در فروشگاه، آدرس محل دریافت مرسولات خود را روی نقشه مشخص و ذخیره کنید.
                <x-slot:action>
                    <x-portal.button size="sm" icon="M12 4v16m8-8H4" wire:click="openAddForm" class="text-xs! [&>svg]:size-3">افزودن آدرس</x-portal.button>
                </x-slot:action>
            </x-portal.empty-state>
        @else
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach($addresses as $addr)
                    <div class="flex flex-col justify-between gap-4 rounded-2xl bg-gray-50 dark:bg-gray-800 p-4">
                        <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <h3 class="min-w-0 flex-1 truncate text-xs text-gray-600 dark:text-gray-300">{{ $addr->title }}</h3>
                                @if($addr->is_default)
                                    <x-portal.status-icon tone="success" size="badge" label="پیش‌فرض" class="shrink-0" />
                                @endif
                            </div>

                            {{-- the city tells two same-titled addresses apart at a glance --}}
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $addr->province }}، {{ $addr->city }}</p>
                            <p class="text-sm leading-6 text-gray-600 dark:text-gray-300">{{ $addr->address }}</p>

                            @if($addr->postal_code)
                                <div class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                                    <svg class="size-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    <span>کد پستی: <span dir="ltr" class="tabular-nums">{{ \Morilog\Jalali\CalendarUtils::convertNumbers($addr->postal_code) }}</span></span>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            @if(!$addr->is_default)
                                <button type="button" wire:click="makeDefault({{ $addr->id }})" class="rounded-full text-xs font-medium text-(--portal-tint-ink) underline-offset-4 outline-none hover:underline focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
                                    انتخاب به عنوان پیش‌فرض
                                </button>
                            @else
                                <span></span>
                            @endif

                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="editAddress({{ $addr->id }})" class="grid size-10 place-items-center rounded-full bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300 shadow-(--portal-shadow) outline-none hover:bg-gray-100 dark:hover:bg-gray-800 focus-visible:ring-2 focus-visible:ring-(--portal-primary)" x-tooltip.raw="ویرایش آدرس" aria-label="ویرایش آدرس">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                <button type="button" @click="confirmDelete = {{ $addr->id }}" class="grid size-10 place-items-center rounded-full bg-white dark:bg-gray-900 text-rose-800 shadow-(--portal-shadow) outline-none hover:bg-rose-50 hover:text-rose-700 focus-visible:ring-2 focus-visible:ring-(--portal-primary)" x-tooltip.raw="حذف آدرس" aria-label="حذف آدرس" aria-haspopup="dialog">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <x-portal.modal show="confirmDelete === {{ $addr->id }}" close="confirmDelete = null" id="delete-address-{{ $addr->id }}" title="حذف این آدرس؟" description="این کار قابل بازگشت نیست.">
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ $addr->title }}</p>
                            <p class="mt-1 text-xs leading-6 text-gray-600 dark:text-gray-300">{{ $addr->province }}، {{ $addr->city }}، {{ $addr->address }}</p>
                            <x-slot:footer>
                                <x-portal.button variant="danger" class="flex-1" wire:click="deleteAddress({{ $addr->id }})" x-on:click="confirmDelete = null">حذف</x-portal.button>
                                <x-portal.button variant="secondary" class="flex-1" x-on:click="confirmDelete = null">انصراف</x-portal.button>
                            </x-slot:footer>
                        </x-portal.modal>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if($showForm)
        <x-portal.sheet show="true" close="$wire.closeForm()" :title="$addressId ? 'ویرایش آدرس' : 'افزودن آدرس جدید'" subtitle="مشخصات آدرس و انتخاب روی نقشه" id="address-sheet-title" class="lg:max-w-2xl!">
        <form wire:submit.prevent="saveAddress" class="flex min-h-0 flex-1 flex-col">
            <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 pb-4">
            {{-- جستجوی آدرس --}}
            <div class="relative space-y-2" x-data="{ showDropdown: true }">
                <label class="block text-sm font-medium text-gray-800 dark:text-gray-200">جستجوی آدرس / محله</label>
                <div class="relative">
                    <input type="text"
                           wire:model.live.debounce.300ms="searchQuery"
                           @focus="showDropdown = true"
                           class="h-10 w-full rounded-xl border-0 bg-gray-100 dark:bg-gray-800 pe-4 ps-11 text-sm text-gray-900 dark:text-gray-100 outline-none placeholder:text-gray-400 placeholder:text-xs md:placeholder:text-sm focus:ring-2 focus:ring-(--portal-primary)"
                           placeholder="مثال: تهران، ونک، ملاصدرا...">
                    <div class="pointer-events-none absolute inset-y-0 start-4 flex items-center text-gray-500 dark:text-gray-400">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>

                {{-- Suggestions dropdown --}}
                @if(!empty($searchQuery) && count($searchResults) > 0)
                    <div x-show="showDropdown" @click.away="showDropdown = false" class="absolute z-50 mt-1 max-h-48 w-full overflow-y-auto rounded-2xl bg-white dark:bg-gray-900 p-1.5 shadow-xl">
                        @foreach($searchResults as $res)
                            <button type="button"
                                    wire:click="selectSearchResult({{ $res['lat'] }}, {{ $res['lng'] }}, '{{ addslashes($res['title']) }}')"
                                    @click="showDropdown = false"
                                    class="flex w-full flex-col gap-0.5 rounded-xl px-3 py-2.5 text-start hover:bg-gray-100 dark:hover:bg-gray-800">
                                <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $res['title'] }}</span>
                                @if(!empty($res['address']))
                                    <span class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $res['address'] }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- انتخابگر نقشه --}}
            <div class="space-y-2">
                <label class="block text-[13px] mb-3 font-medium text-gray-800 dark:text-gray-200">انتخاب موقعیت روی نقشه</label>
                <div class="relative overflow-hidden rounded-2xl">
                    <div
                        x-data="{
                            initMap() {
                                let map = null;
                                let marker = null;
                                const lat = $wire.lat || 35.6892;
                                const lng = $wire.lng || 51.3890;
                                const provider = @js($mapProvider);
                                const apiKey = @js($mapApiKey);

                                const setupEvents = (leafletMap) => {
                                    marker = L.marker([lat, lng], { draggable: true }).addTo(leafletMap);

                                    leafletMap.on('click', (e) => {
                                        const newLat = e.latlng.lat;
                                        const newLng = e.latlng.lng;
                                        marker.setLatLng([newLat, newLng]);
                                        $wire.fetchAddressFromCoordinates(newLat, newLng);
                                    });

                                    marker.on('dragend', (e) => {
                                        const newLat = marker.getLatLng().lat;
                                        const newLng = marker.getLatLng().lng;
                                        $wire.fetchAddressFromCoordinates(newLat, newLng);
                                    });

                                    window.addEventListener('mapMoveTo', (e) => {
                                        const targetLat = e.detail.lat;
                                        const targetLng = e.detail.lng;
                                        if (map && marker) {
                                            map.setView([targetLat, targetLng], 16);
                                            marker.setLatLng([targetLat, targetLng]);
                                        }
                                    });

                                    setTimeout(() => leafletMap.invalidateSize(), 250);
                                };

                                if (provider === 'neshan' && apiKey) {
                                    const initNeshan = () => {
                                        try {
                                            map = new L.Map(this.$el, {
                                                key: apiKey,
                                                maptype: 'dreamy',
                                                poi: true,
                                                traffic: false,
                                                center: [lat, lng],
                                                zoom: 15
                                            });
                                            setupEvents(map);
                                        } catch (err) {
                                            // Handle error
                                        }
                                    };

                                    if (typeof L !== 'undefined' && L.Map && L.Map.prototype.addGoogleLayer) {
                                        initNeshan();
                                    } else {
                                        const css = document.createElement('link');
                                        css.href = 'https://static.neshan.org/sdk/leaflet/1.4.0/leaflet.css';
                                        css.rel = 'stylesheet';
                                        document.head.appendChild(css);

                                        const script = document.createElement('script');
                                        script.src = 'https://static.neshan.org/sdk/leaflet/1.4.0/leaflet.js';
                                        script.onload = initNeshan;
                                        document.head.appendChild(script);
                                    }
                                } else {
                                    if (typeof L === 'undefined') {
                                        return;
                                    }

                                    map = L.map(this.$el).setView([lat, lng], 15);

                                    if (provider === 'map_ir' && apiKey) {
                                        if (!L.TileLayer.WMS.Header) {
                                            L.TileLayer.WMS.Header = L.TileLayer.WMS.extend({
                                                initialize: function (url, options) {
                                                    const wmsOptions = Object.assign({}, options);
                                                    this.headers = wmsOptions.headers || {};
                                                    delete wmsOptions.headers;
                                                    L.TileLayer.WMS.prototype.initialize.call(this, url, wmsOptions);
                                                },
                                                createTile: function (coords, done) {
                                                    const url = this.getTileUrl(coords);
                                                    const img = document.createElement('img');

                                                    fetch(url, {
                                                        method: 'GET',
                                                        headers: this.headers,
                                                        mode: 'cors'
                                                    })
                                                    .then(response => {
                                                        if (!response.ok) throw new Error('Network response was not ok');
                                                        return response.blob();
                                                    })
                                                    .then(blob => {
                                                        const objectURL = URL.createObjectURL(blob);
                                                        img.onload = () => {
                                                            URL.revokeObjectURL(objectURL);
                                                            done(null, img);
                                                        };
                                                        img.onerror = () => {
                                                            done(new Error('Image load error'), img);
                                                        };
                                                        img.src = objectURL;
                                                    })
                                                    .catch(error => {
                                                        done(error, img);
                                                    });

                                                    return img;
                                                }
                                            });

                                            L.tileLayer.wms.header = function (url, options) {
                                                return new L.TileLayer.WMS.Header(url, options);
                                            };
                                        }

                                        L.tileLayer.wms.header('https://map.ir/shiveh', {
                                            layers: 'Shiveh:Shiveh',
                                            format: 'image/png',
                                            transparent: true,
                                            maxZoom: 18,
                                            headers: {
                                                'x-api-key': apiKey
                                            },
                                            attribution: '&copy; Map.ir'
                                        }).addTo(map);
                                    } else {
                                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                            maxZoom: 18,
                                            attribution: '&copy; OpenStreetMap'
                                        }).addTo(map);
                                    }
                                    setupEvents(map);
                                }
                            }
                        }"
                        x-init="initMap()"
                        id="address-map"
                        wire:ignore
                        class="h-72 w-full bg-gray-100 dark:bg-gray-800 lg:h-80"
                        style="z-index: 10;">
                    </div>

                    {{-- GPS locator --}}
                    <button type="button" onclick="
                        if (navigator.geolocation) {
                            navigator.geolocation.getCurrentPosition(
                                (position) => {
                                    const userLat = position.coords.latitude;
                                    const userLng = position.coords.longitude;
                                    window.dispatchEvent(new CustomEvent('mapMoveTo', { detail: { lat: userLat, lng: userLng } }));
                                    $wire.fetchAddressFromCoordinates(userLat, userLng);
                                },
                                (error) => {
                                    alert('خطا در دریافت موقعیت از GPS: ' + error.message);
                                },
                                { enableHighAccuracy: true, timeout: 8000 }
                            );
                        } else {
                            alert('مرورگر شما از GPS پشتیبانی نمی کند.');
                        }
                    " class="absolute bottom-12 start-2.5 z-[20] grid size-11 place-items-center rounded-full bg-white dark:bg-gray-900 text-gray-800 dark:text-gray-200 shadow-(--portal-shadow) outline-none hover:bg-gray-100 dark:hover:bg-gray-800 focus-visible:ring-2 focus-visible:ring-(--portal-primary)" title="موقعیت فعلی من (GPS)" aria-label="موقعیت فعلی من (GPS)">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" stroke-width="2" />
                            <circle cx="12" cy="12" r="8" stroke-width="2" />
                            <path d="M12 2v2M12 20v2M2 12h2M20 12h2" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </button>

                    <div class="absolute bottom-2 end-2 z-[20] max-w-[calc(100%-4.5rem)] rounded-full bg-white/90 px-3 py-1.5 text-xs text-gray-600 dark:text-gray-300 shadow-(--portal-shadow) backdrop-blur">
                        برای تغییر مکان، نشانگر را بکشید یا روی نقشه کلیک کنید.
                    </div>
                </div>
            </div>

            {{-- فیلدهای جزئیات آدرس --}}
            <div class="relative">
                <div wire:loading wire:target="fetchAddressFromCoordinates" class="absolute inset-0 z-[40] flex items-center justify-center rounded-3xl bg-white/60 backdrop-blur-[3px] transition-all">
                    <div class="flex flex-col items-center gap-3 rounded-2xl bg-white dark:bg-gray-900 px-6 py-4 shadow-xl">
                        <div class="size-8 animate-spin rounded-full border-4 border-(--portal-primary) border-t-transparent"></div>
                        <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">در حال دریافت نشانی روی نقشه...</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @php
                        $jsonPath = base_path('Modules/Clients/resources/data/iran-provinces-cities.json');
                        $provincesData = file_exists($jsonPath) ? json_decode(file_get_contents($jsonPath), true) : [];
                        $allProvinces = array_keys($provincesData);
                    @endphp
                    <div class="grid grid-cols-1 gap-4 md:col-span-2 md:grid-cols-2"
                         x-data="{
                             province: @entangle('province'),
                             city: @entangle('city'),
                             provinces: @js($allProvinces),
                             cities: [],
                             provincesData: @js($provincesData),
                             init() {
                                 if (this.province && this.provincesData[this.province]) {
                                     this.cities = this.provincesData[this.province];
                                 }
                                 this.$watch('province', value => {
                                     this.cities = (value && this.provincesData[value]) ? this.provincesData[value] : [];
                                     if (value && this.cities && !this.cities.includes(this.city)) {
                                         this.city = '';
                                     }
                                 });
                             }
                         }">

                        {{-- Province Selector --}}
                        <div>
                            <label class="mb-2 block text-xs font-medium text-gray-800 dark:text-gray-200">استان <span class="text-rose-800">*</span></label>
                            <x-portal.combobox x-model="province" options-expr="provinces" placeholder="انتخاب استان..." />
                            @error('province') <span class="mt-1 block text-xs text-rose-800">{{ $message }}</span> @enderror
                        </div>

                        {{-- City Selector --}}
                        <div>
                            <label class="mb-2 block text-xs font-medium text-gray-800 dark:text-gray-200">شهر <span class="text-rose-800">*</span></label>
                            <x-portal.combobox x-model="city" options-expr="cities" disabled-expr="!province" placeholder="انتخاب شهر..." />
                            @error('city') <span class="mt-1 block text-xs text-rose-800">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label for="address-text-input" class="mb-2 block text-xs font-medium text-gray-800 dark:text-gray-200">نشانی دقیق پستی</label>
                        <textarea id="address-text-input" wire:model="address" rows="3" class="min-h-24 w-full resize-y rounded-xl border-0 bg-gray-100 dark:bg-gray-800 p-4 text-sm text-gray-900 dark:text-gray-100 outline-none placeholder:text-gray-400 placeholder:text-xs md:placeholder:text-sm focus:ring-2 focus:ring-(--portal-primary)"></textarea>
                        @error('address') <span class="mt-1 block text-xs text-rose-800">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="address-postal-input" class="mb-2 block text-xs font-medium text-gray-800 dark:text-gray-200">کد پستی</label>
                        <input type="text" id="address-postal-input" wire:model.defer="postal_code" dir="ltr" inputmode="numeric" class="h-10 w-full rounded-xl border-0 bg-gray-100 dark:bg-gray-800 px-4 text-sm tabular-nums text-gray-900 dark:text-gray-100 outline-none placeholder:text-gray-400 placeholder:text-xs md:placeholder:text-sm focus:ring-2 focus:ring-(--portal-primary) dir-ltr" placeholder="1234567890">
                        @error('postal_code') <span class="mt-1 block text-xs text-rose-800">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="address_title" class="mb-2 block text-xs font-medium text-gray-800 dark:text-gray-200">عنوان آدرس (خانه، محل کار و...)</label>
                        <input type="text" id="address_title" wire:model.defer="title" class="h-10 w-full rounded-xl border-0 bg-gray-100 dark:bg-gray-800 px-4 text-sm text-gray-900 dark:text-gray-100 outline-none placeholder:text-gray-400 placeholder:text-xs md:placeholder:text-sm focus:ring-2 focus:ring-(--portal-primary)" placeholder="مثال: خانه">
                        @error('title') <span class="mt-1 block text-xs text-rose-800">{{ $message }}</span> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <x-portal.cell-switch wire:model.defer="is_default" value="1" title="قرار دادن به عنوان آدرس پیش‌فرض جهت ارسال سفارشات" description="این آدرس هنگام ثبت سفارش به‌طور پیش‌فرض انتخاب می‌شود." />
                    </div>
                </div>
            </div>
            </div>

            {{-- دکمه‌های عملیاتی --}}
            <div class="flex shrink-0 items-center gap-3 px-5 pb-5 pt-3">
                <button type="submit" class="inline-flex h-10 flex-1 items-center justify-center rounded-full bg-(--portal-primary) px-6 text-[13px] font-semibold text-(--portal-on-primary) outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2">
                    ذخیره آدرس
                </button>
                <button type="button" wire:click="closeForm" class="inline-flex h-10 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800 px-6 text-[13px] font-semibold text-gray-800 dark:text-gray-200 outline-none hover:bg-gray-200 dark:hover:bg-gray-700 focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
                    انصراف
                </button>
            </div>
        </form>
        </x-portal.sheet>
    @endif
</div>
