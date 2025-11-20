<?php include 'header.php'; ?>

<main>
    <section class="bg-gray-100 py-16">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl md:text-5xl font-extrabold text-gray-800 mb-4">About Us</h2>
            <p class="max-w-3xl mx-auto text-lg text-gray-600 mb-12">
                PetConnect was created by a passionate student team from Technological Institute of the Philippines to help pet owners with their concerns and bring a healthier online environment for pets and their owners.
            </p>

            <div class="flex flex-wrap justify-center gap-8">
                <!-- Team Member Cards -->
                <div class="relative w-64 rounded-xl overflow-hidden shadow-lg transition-transform hover:scale-105">
                    <div class="w-full h-80 overflow-hidden">
                        <img src="images/Asher.png" alt="Pete Asher Cequena" class="w-full h-full object-cover">
                    </div>
                    <div class="absolute bottom-0 left-0 w-full p-6 text-white z-10">
                        <div class="absolute inset-0 bg-gradient-to-t from-black to-transparent z-0"></div>
                        <div class="relative z-10">
                            <h5 class="text-lg font-bold">Pete Asher Cequena</h5>
                            <h6 class="text-sm opacity-90">Front-end Developer</h6>
                        </div>
                    </div>
                </div>

                <div class="relative w-64 rounded-xl overflow-hidden shadow-lg transition-transform hover:scale-105">
                    <div class="w-full h-80 overflow-hidden">
                        <img src="images/Angel.png" alt="Angel lyn Taboy" class="w-full h-full object-cover">
                    </div>
                    <div class="absolute bottom-0 left-0 w-full p-6 text-white z-10">
                        <div class="absolute inset-0 bg-gradient-to-t from-black to-transparent z-0"></div>
                        <div class="relative z-10">
                            <h5 class="text-lg font-bold">Angel lyn Taboy</h5>
                            <h6 class="text-sm opacity-90">Researcher</h6>
                        </div>
                    </div>
                </div>

                <div class="relative w-64 rounded-xl overflow-hidden shadow-lg transition-transform hover:scale-105">
                    <div class="w-full h-80 overflow-hidden">
                        <img src="images/Andrei.jpg" alt="Andrei Abelardo" class="w-full h-full object-cover">
                    </div>
                    <div class="absolute bottom-0 left-0 w-full p-6 text-white z-10">
                        <div class="absolute inset-0 bg-gradient-to-t from-black to-transparent z-0"></div>
                        <div class="relative z-10">
                            <h5 class="text-lg font-bold">Andrei Abelardo</h5>
                            <h6 class="text-sm opacity-90">Back-end Developer</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white py-16 text-center">
        <div class="container mx-auto px-4">
            <div class="flex flex-wrap justify-center gap-12 max-w-5xl mx-auto">
                <div class="max-w-md text-center">
                    <div class="text-5xl mb-4">🎯</div>
                    <h3 class="text-2xl font-bold mb-4">Our Mission</h3>
                    <p class="text-gray-600 leading-relaxed">
                        To create a supportive digital community where pet owners can connect, share experiences, and receive guidance to ensure the best care for their beloved companions.
                    </p>
                </div>
                <div class="max-w-md text-center">
                    <div class="text-5xl mb-4">💚</div>
                    <h3 class="text-2xl font-bold mb-4">Our Values</h3>
                    <p class="text-gray-600 leading-relaxed">
                        We believe in compassion, community support, and responsible pet ownership. Every pet deserves love, care, and attention from informed and caring owners.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-gray-100 py-16 text-center">
        <div class="container mx-auto px-4">
            <h2 class="text-4xl md:text-5xl font-extrabold text-gray-800 mb-12">Why We Built PetConnect</h2>
            <div class="flex flex-wrap justify-center gap-8">
                <div class="bg-white p-8 rounded-3xl shadow-md transition-transform hover:-translate-y-2 w-80">
                    <div class="text-4xl text-orange-500 mb-4">👥</div>
                    <h4 class="text-xl font-bold mb-2">Build Community</h4>
                    <p class="text-gray-600">Connect pet owners who share similar experiences and challenges in caring for their pets.</p>
                </div>
                <div class="bg-white p-8 rounded-3xl shadow-md transition-transform hover:-translate-y-2 w-80">
                    <div class="text-4xl text-purple-500 mb-4">💜</div>
                    <h4 class="text-xl font-bold mb-2">Share Knowledge</h4>
                    <p class="text-gray-600">Enable experienced pet owners to share their knowledge and help others make informed decisions.</p>
                </div>
                <div class="bg-white p-8 rounded-3xl shadow-md transition-transform hover:-translate-y-2 w-80">
                    <div class="text-4xl text-blue-500 mb-4">🏅</div>
                    <h4 class="text-xl font-bold mb-2">Improve Care</h4>
                    <p class="text-gray-600">Help pets receive better care through community support and shared experiences.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>