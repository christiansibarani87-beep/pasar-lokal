@if(session('success'))<div hidden data-flash="{{ session('success') }}" data-type="success"></div>@endif
@if(session('error'))<div hidden data-flash="{{ session('error') }}" data-type="error"></div>@endif
@if(session('status') === 'profile-updated')<div hidden data-flash="Profil berhasil disimpan." data-type="success"></div>@endif
