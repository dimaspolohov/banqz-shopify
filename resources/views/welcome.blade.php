@extends('layouts.app')

@section('content')
    <div class="relative flex items-top justify-center min-h-screen bg-white sm:items-center sm:pt-0">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden form-box container">
                <h5>Welcome {{ $shopDomain ?? Auth::user()->name }}</h5>
                <p class="text-center subtitle">
                    To connect your Quidkey account, please enter your Client ID and Client Secret. You can find these in your Quidkey Merchant Portal.
                    <a class="tooltip-help" data-toggle="tooltip" data-placement="bottom" data-html="true" title="1. Go to your <a target='_blank' href='https://merchants.quidkey.com/login'>Quidkey Merchant Portal</a>.<br>2. Navigate to Install <b>Quidkey > Connect Account</b>.<br>3. Copy your <b>Client ID</b> and <b>Client Secret</b>.<br>4. Paste them below and click <b>Connect Quidkey</b>.">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-info-circle" viewBox="0 0 16 16">
                            <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                            <path d="m8.93 6.588-2.29.287-.082.38.45.083c.294.07.352.176.288.469l-.738 3.468c-.194.897.105 1.319.808 1.319.545 0 1.178-.252 1.465-.598l.088-.416c-.2.176-.492.246-.686.246-.275 0-.375-.193-.304-.533zM9 4.5a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/>
                        </svg>
                    </a>
                </p>
                <form method="POST" action="{{route('shopify.store')}}" class="form-quidkey grid grid-cols-1 p-3">
                    @csrf
                    <input type="hidden" name="shop" value="{{$store->name}}">
                    <div class="form-group">
                        <label for="client_id" class="leading-7 font-semibold store-label">Client ID</label>
                        <input type="text" id="client_id" name="client_id" value="{{$store->client_id}}" placeholder="Enter client id value" required>
                        @error('client_id')
                        <p class='text-danger text-xs pt-1'> {{ $message }} </p>
                        @enderror
                    </div>

                    <div class="form-group relative">
                        <label for="client_secret" class="leading-7 font-semibold store-label">Client secret</label>
                        <div class="flex flex-row">
                            <input type="password" id="client_secret" name="client_secret" value="{{ $store->client_secret }}" placeholder="Enter client secret value" required class="pr-10 w-full">

                            <!-- Кнопка-глаз -->
                            <a type="button" onclick="toggleSecretVisibility()" class="eye-button" id="toggle-secret">
                                <!-- SVG открытого глаза по умолчанию -->
                                <span id="eye-open">
                                <!-- вставляем открытый глаз -->
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                                    <g clip-path="url(#clip0_979_112)">
                                        <path d="M0.666016 7.99996C0.666016 7.99996 3.33268 2.66663 7.99935 2.66663C12.666 2.66663 15.3327 7.99996 15.3327 7.99996C15.3327 7.99996 12.666 13.3333 7.99935 13.3333C3.33268 13.3333 0.666016 7.99996 0.666016 7.99996Z" stroke="#C2C9D1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M0.666016 7.99996C0.666016 7.99996 3.33268 2.66663 7.99935 2.66663C12.666 2.66663 15.3327 7.99996 15.3327 7.99996C15.3327 7.99996 12.666 13.3333 7.99935 13.3333C3.33268 13.3333 0.666016 7.99996 0.666016 7.99996Z" stroke="black" stroke-opacity="0.25" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M8 10C9.10457 10 10 9.10457 10 8C10 6.89543 9.10457 6 8 6C6.89543 6 6 6.89543 6 8C6 9.10457 6.89543 10 8 10Z" stroke="#C2C9D1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M8 10C9.10457 10 10 9.10457 10 8C10 6.89543 9.10457 6 8 6C6.89543 6 6 6.89543 6 8C6 9.10457 6.89543 10 8 10Z" stroke="black" stroke-opacity="0.25" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </g>
                                    <defs>
                                        <clipPath id="clip0_979_112">
                                            <rect width="16" height="16" fill="white"/>
                                        </clipPath>
                                    </defs>
                                </svg>
                            </span>
                                <span id="eye-closed" style="display: none;">
            <!-- вставляем закрытый глаз -->
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                                    <g clip-path="url(#clip0_980_575)">
                                        <path d="M6.59935 2.82664C7.05824 2.71923 7.52806 2.66554 7.99935 2.66664C12.666 2.66664 15.3327 7.99998 15.3327 7.99998C14.928 8.75705 14.4454 9.4698 13.8927 10.1266M9.41268 9.41331C9.22958 9.60981 9.00878 9.76741 8.76345 9.87673C8.51812 9.98604 8.25328 10.0448 7.98474 10.0496C7.7162 10.0543 7.44946 10.0049 7.20042 9.9043C6.95139 9.80371 6.72516 9.654 6.53525 9.46408C6.34533 9.27416 6.19561 9.04794 6.09502 8.7989C5.99443 8.54987 5.94503 8.28312 5.94977 8.01458C5.95451 7.74604 6.01329 7.48121 6.1226 7.23587C6.23191 6.99054 6.38952 6.76974 6.58602 6.58664M11.9593 11.96C10.8197 12.8286 9.43209 13.3099 7.99935 13.3333C3.33268 13.3333 0.666016 7.99998 0.666016 7.99998C1.49528 6.45457 2.64544 5.10438 4.03935 4.03998L11.9593 11.96Z" stroke="#C2C9D1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M6.59935 2.82664C7.05824 2.71923 7.52806 2.66554 7.99935 2.66664C12.666 2.66664 15.3327 7.99998 15.3327 7.99998C14.928 8.75705 14.4454 9.4698 13.8927 10.1266M9.41268 9.41331C9.22958 9.60981 9.00878 9.76741 8.76345 9.87673C8.51812 9.98604 8.25328 10.0448 7.98474 10.0496C7.7162 10.0543 7.44946 10.0049 7.20042 9.9043C6.95139 9.80371 6.72516 9.654 6.53525 9.46408C6.34533 9.27416 6.19561 9.04794 6.09502 8.7989C5.99443 8.54987 5.94503 8.28312 5.94977 8.01458C5.95451 7.74604 6.01329 7.48121 6.1226 7.23587C6.23191 6.99054 6.38952 6.76974 6.58602 6.58664M11.9593 11.96C10.8197 12.8286 9.43209 13.3099 7.99935 13.3333C3.33268 13.3333 0.666016 7.99998 0.666016 7.99998C1.49528 6.45457 2.64544 5.10438 4.03935 4.03998L11.9593 11.96Z" stroke="black" stroke-opacity="0.25" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M0.666016 0.666626L15.3327 15.3333" stroke="#C2C9D1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M0.666016 0.666626L15.3327 15.3333" stroke="black" stroke-opacity="0.25" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </g>
                                    <defs>
                                        <clipPath id="clip0_980_575">
                                            <rect width="16" height="16" fill="white"/>
                                        </clipPath>
                                    </defs>
                                </svg>
                            </span>
                            </a>
                        </div>

                        @error('client_secret')
                        <p class='text-danger text-xs pt-1'>{{ $message }}</p>
                        @enderror
                    </div>
                    @if(!empty($formErrors) || !empty($success))
                        <div id="alert" class="alert-box">
                            @if (!empty($success))
                                @include('notice.success')
                            @endif
                            @if (!empty($formErrors))
                                @foreach($formErrors as $error)
                                    @include('notice.error')
                                @endforeach
                            @endif
                        </div>
                    @endif
                    <div class="button-box">
                        <button type="submit" class="btn btn-primary">Connect Quidkey</button>
                    </div>

                    <p class="text-center subtitle account-notice">
                        Don’t have a Quidkey account? <a target="_blank" href="https://merchants.quidkey.com/signup">Sign up</a>
                    </p>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            $(function () {
                $('[data-toggle="tooltip"]').tooltip()
            })
        });
        function toggleSecretVisibility() {
            const input = document.getElementById('client_secret');
            const eyeOpen = document.getElementById('eye-open');
            const eyeClosed = document.getElementById('eye-closed');

            if (input.type === 'password') {
                input.type = 'text';
                eyeOpen.style.display = 'none';
                eyeClosed.style.display = 'inline';
            } else {
                input.type = 'password';
                eyeOpen.style.display = 'inline';
                eyeClosed.style.display = 'none';
            }
        }
    </script>
@endpush