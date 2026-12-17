<a class="side-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-grid"></i><span>Ringkasan</span></a>
<a class="side-link {{ request()->routeIs('admin.sellers*') ? 'active' : '' }}" href="{{ route('admin.sellers') }}"><i class="bi bi-patch-check"></i><span>Penjual</span></a>
<a class="side-link {{ request()->routeIs('admin.products*') ? 'active' : '' }}" href="{{ route('admin.products') }}"><i class="bi bi-stars"></i><span>Produk & Kurasi</span></a>
<a class="side-link {{ request()->routeIs('admin.complaints*') ? 'active' : '' }}" href="{{ route('admin.complaints') }}"><i class="bi bi-chat-left-dots"></i><span>Komplain</span></a>
