<div class="alert" role="alert">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
        <rect x="0.75" y="0.75" width="18.5" height="18.5" rx="9.25" stroke="#0BBE35" stroke-width="1.5"/>
        <path d="M14 7L8.5 12.5L6 10" stroke="#0BBE35" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <b class="">Connection successful.</b>
    <p class="">
        Your connection was successful, you are being redirected back to the Shopify store.
    </p>
</div>

@push('js')
    <script>
        window.setTimeout( function(){
            window.location = "{{$app_link}}";
        }, 2500 );
    </script>
@endpush