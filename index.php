<?php include 'header.php'; ?>

<main>
    <div class="container mx-auto px-4 py-8 text-center">
        <h1 class="text-2xl md:text-3xl font-extrabold text-gray-800 mb-4">Welcome to PetConnect – Where Every Pet Owner Belongs!</h1>
        <p class="text-lg md:text-xl text-gray-600 mb-8">This is your go-to platform for building meaningful connections with fellow pet lovers, exchanging helpful tips on care and training, seeking guidance for pet health and well-being, and finding encouragement from a supportive community that truly understands.</p>
        <div class="w-full max-w-xl mx-auto bg-gray-200 rounded-lg shadow-lg overflow-hidden">
            <img src="images/hero_img.jpg" alt="PetConnect Hero Image" class="w-full h-auto">
        </div>
        <div class="flex flex-col md:flex-row justify-center gap-4 mt-8">
            <a href="pettalk.php" class="bg-blue-500 text-white font-semibold py-3 px-8 rounded-full shadow-lg hover:bg-blue-600 transition duration-300 transform hover:scale-105">
                Get Started
            </a>
            <a href="pettalk.php" class="bg-green-500 text-white font-semibold py-3 px-8 rounded-full shadow-lg hover:bg-green-600 transition duration-300 transform hover:scale-105">
                Browse Posts
            </a>
        </div>
    </div>

    <!-- Features -->
    <section class="features py-16 bg-white">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl mx-auto">
                <div class="feature-card text-center p-6">
                    <div class="text-4xl mb-4">👥</div>
                    <h3 class="text-xl font-bold mb-4">Connect with Pet Parents</h3>
                    <p class="text-gray-600">Join a community of passionate pet owners sharing experiences, advice, and support for all types of pets.</p>
                </div>
                <div class="feature-card text-center p-6">
                    <div class="text-4xl mb-4">💬</div>
                    <h3 class="text-xl font-bold mb-4">Get Expert Advice</h3>
                    <p class="text-gray-600">Share your pet concerns and receive helpful advice from experienced pet owners and professionals.</p>
                </div>
                <div class="feature-card text-center p-6">
                    <div class="text-4xl mb-4">🛡️</div>
                    <h3 class="text-xl font-bold mb-4">Safe Environment</h3>
                    <p class="text-gray-600">Enjoy a supportive and moderated community focused on the wellbeing of pets and their owners.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Support Section -->
    <section class="support py-16 bg-gray-50">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold mb-8">Support for All Types of Pets</h2>
            <div class="flex flex-wrap justify-center gap-4 max-w-4xl mx-auto">
                <span class="bg-yellow-100 text-yellow-800 px-4 py-2 rounded-full font-semibold">🐱 Cats</span>
                <span class="bg-blue-100 text-blue-800 px-4 py-2 rounded-full font-semibold">🐶 Dogs</span>
                <span class="bg-green-100 text-green-800 px-4 py-2 rounded-full font-semibold">🐦 Birds</span>
                <span class="bg-cyan-100 text-cyan-800 px-4 py-2 rounded-full font-semibold">🐟 Fish</span>
                <span class="bg-pink-100 text-pink-800 px-4 py-2 rounded-full font-semibold">🐰 Rabbits</span>
                <span class="bg-amber-100 text-amber-800 px-4 py-2 rounded-full font-semibold">🐹 Hamsters</span>
                <span class="bg-emerald-100 text-emerald-800 px-4 py-2 rounded-full font-semibold">🦎 Reptiles</span>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>