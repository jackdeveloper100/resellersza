@extends('frontend.layouts.app')

@section('content')
<div class="container text-center my-5">
    <h4>Pay with Yoco</h4>
    <p>Amount: <strong>{{ single_price($amount) }}</strong></p>
    <p class="text-muted">Supports Card, Google Pay & Apple Pay</p>

    <form id="checkoutForm" action="{{ route('yoco.create.checkout') }}" method="POST">
        @csrf
        <input type="hidden" name="amount" value="{{ $amount }}">
        <input type="hidden" name="currency" value="{{ $currency }}">
        <input type="hidden" name="description" value="{{ $description }}">
        
        <button type="submit" id="payButton" class="btn btn-primary mt-4">
            Pay Now
        </button>
    </form>

    <!-- Loader -->
    <div id="loader" class="mt-4" style="display: none;">
        <div class="processing-wrapper text-primary fw-bold d-flex flex-column align-items-center">
            <p class="processing-text mb-2">Creating checkout<span class="dots"></span></p>
            <div class="spinner mt-1"></div>
        </div>
    </div>
</div>

<style>
    .processing-text {
        font-size: 1.1rem;
        letter-spacing: 0.5px;
    }

    /* Animated dots after text */
    .dots::after {
        content: '';
        animation: dots 1.5s steps(5, end) infinite;
    }
    @keyframes dots {
        0%, 20% { content: ''; }
        40% { content: '.'; }
        60% { content: '..'; }
        80%, 100% { content: '...'; }
    }

    /* Circle spinner */
    .spinner {
        width: 28px;
        height: 28px;
        border: 3px solid #9e1e5733; /* light border with ~20% opacity */
        border-top-color: #9e1e57;
        border-radius: 50%;
        animation: spin 0.9s linear infinite;
    }

    @keyframes spin {
        100% {
            transform: rotate(360deg);
        }
    }
</style>

<script>
    const form = document.getElementById('checkoutForm');
    const payButton = document.getElementById('payButton');
    const loader = document.getElementById('loader');

    form.addEventListener('submit', function(e) {
        // Show loader
        payButton.disabled = true;
        loader.style.display = 'block';
    });
</script>
@endsection