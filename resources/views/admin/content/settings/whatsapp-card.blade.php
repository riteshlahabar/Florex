{{--
 | The WhatsApp number sign-in codes and order updates are sent from. The state
 | and the QR code come from the service itself, so they are read by script
 | (public/admin/js/whatsapp-link.js) rather than holding up the page.
 --}}
<x-admin.card title="WhatsApp connection" sub="Sign-in codes and order updates are sent from this number.">
    <div data-whatsapp-link data-url="{{ route('admin.content.settings.whatsapp.status') }}">
        <p class="mb-3" data-state role="status">Checking the connection&hellip;</p>

        <div class="d-none mb-3" data-qr>
            <img alt="WhatsApp QR code" width="260" height="260" class="border b-r-10">
            <p class="f-light mt-2 mb-0">On the phone, open WhatsApp &gt; Linked devices &gt; Link a device, and scan this code.</p>
        </div>

        <form novalidate method="POST" action="{{ route('admin.content.settings.whatsapp.disconnect') }}" class="d-none" data-disconnect>
            @csrf
            <button type="submit" class="btn btn-outline-danger">Disconnect this number</button>
        </form>
    </div>
</x-admin.card>
<script src="{{ asset('admin/js/whatsapp-link.js') }}?v={{ filemtime(public_path('admin/js/whatsapp-link.js')) }}" defer></script>
