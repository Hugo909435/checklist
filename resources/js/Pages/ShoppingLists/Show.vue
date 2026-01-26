<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    list: Object,
    recurringItems: Array,
});

const showAddModal = ref(false);
const showNotFoundModal = ref(false);
const showPhotoModal = ref(false);
const showPrelistModal = ref(false);
const currentItem = ref(null);

const addForm = useForm({
    name: '',
    photo: null,
});

const notFoundForm = useForm({
    carry_over: false,
});

const pendingItems = computed(() =>
    props.list.items.filter(item => item.pivot.status === 'pending')
);

const foundItems = computed(() =>
    props.list.items.filter(item => item.pivot.status === 'found')
);

const notFoundItems = computed(() =>
    props.list.items.filter(item => item.pivot.status === 'not_found')
);

const completedItems = computed(() =>
    props.list.items.filter(item => item.pivot.status === 'found' || item.pivot.status === 'not_found')
);

const progressPercentage = computed(() => {
    if (props.list.items.length === 0) return 0;
    return Math.round((completedItems.value.length / props.list.items.length) * 100);
});

const listItemIds = computed(() => props.list.items.map(item => item.id));

const availableRecurringItems = computed(() =>
    props.recurringItems.filter(item => !listItemIds.value.includes(item.id))
);

const addItem = () => {
    addForm.post(route('list-items.store', props.list.id), {
        forceFormData: true,
        onSuccess: () => {
            addForm.reset();
            showAddModal.value = false;
        },
    });
};

const openPhotoModal = (item) => {
    if (item.photo_path) {
        currentItem.value = item;
        showPhotoModal.value = true;
    }
};

const handlePhotoChange = (event) => {
    addForm.photo = event.target.files[0];
};

const toggleItemStatus = (item) => {
    const newStatus = item.pivot.status === 'pending' ? 'found' : 'pending';

    router.patch(route('list-items.update', [props.list.id, item.id]), {
        status: newStatus,
    }, {
        preserveScroll: true,
    });
};

const markAsNotFound = (item) => {
    currentItem.value = item;
    showNotFoundModal.value = true;
};

const confirmNotFound = () => {
    router.patch(route('list-items.update', [props.list.id, currentItem.value.id]), {
        status: 'not_found',
        carry_over: notFoundForm.carry_over,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showNotFoundModal.value = false;
            notFoundForm.reset();
            currentItem.value = null;
        },
    });
};

const removeItem = (item) => {
    if (confirm('Supprimer cet article de la liste ?')) {
        router.delete(route('list-items.destroy', [props.list.id, item.id]), {
            preserveScroll: true,
        });
    }
};

const completeList = () => {
    if (confirm('Terminer cette liste de courses ?')) {
        router.post(route('shopping-lists.complete', props.list.id));
    }
};

const deleteList = () => {
    if (confirm('Supprimer définitivement cette liste ?')) {
        router.delete(route('shopping-lists.destroy', props.list.id));
    }
};

const addFromPrelist = (item) => {
    router.post(route('list-items.store', props.list.id), {
        name: item.name,
    }, {
        preserveScroll: true,
    });
};

const updateQuantity = (item, change) => {
    const newQuantity = item.pivot.quantity + change;

    if (newQuantity < 1) return;

    router.patch(route('list-items.update', [props.list.id, item.id]), {
        quantity: newQuantity,
    }, {
        preserveScroll: true,
    });
};

</script>

<template>
    <Head :title="list.name" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center gap-2">
                <div class="flex items-center gap-2 sm:gap-4 min-w-0">
                    <Link
                        :href="route('shopping-lists.index')"
                        class="text-gray-600 hover:text-gray-800 flex-shrink-0"
                    >
                        ←
                    </Link>
                    <h2 class="font-semibold text-lg sm:text-xl text-gray-800 leading-tight truncate">
                        {{ list.name }}
                    </h2>
                    <span
                        v-if="list.status === 'completed'"
                        class="bg-green-100 text-green-800 px-2 sm:px-3 py-1 rounded-full text-xs sm:text-sm flex-shrink-0"
                    >
                        ✓
                    </span>
                </div>
                <div v-if="list.status === 'active'" class="flex gap-2 flex-shrink-0">
                    <button
                        @click="showPrelistModal = true"
                        class="bg-blue-500 hover:bg-blue-600 text-white px-3 sm:px-4 py-2 rounded-lg flex items-center gap-2"
                        title="Pré-liste"
                    >
                        <span>📋</span>
                        <span class="hidden sm:inline">Pré-liste</span>
                    </button>
                    <button
                        @click="showAddModal = true"
                        class="bg-green-500 hover:bg-green-600 text-white px-3 sm:px-4 py-2 rounded-lg flex items-center gap-2"
                        title="Ajouter"
                    >
                        <span>➕</span>
                        <span class="hidden sm:inline">Ajouter</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <!-- Barre de progression -->
                <div v-if="list.items.length > 0" class="mb-8 bg-white rounded-lg shadow p-4">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Progression</span>
                        <span class="text-sm font-medium text-gray-700">
                            {{ completedItems.length }} / {{ list.items.length }} articles traités
                        </span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-3">
                        <div
                            class="bg-green-500 h-3 rounded-full transition-all duration-300"
                            :style="{ width: progressPercentage + '%' }"
                        ></div>
                    </div>
                    <p class="text-center text-sm text-gray-500 mt-2">{{ progressPercentage }}% complété</p>
                </div>

                <!-- Articles à acheter -->
                <div v-if="pendingItems.length > 0" class="mb-8">
                    <h3 class="text-lg font-semibold mb-4">À acheter ({{ pendingItems.length }})</h3>
                    <div class="bg-white rounded-lg shadow divide-y">
                        <div
                            v-for="item in pendingItems"
                            :key="item.id"
                            class="p-4 flex items-center gap-4 hover:bg-gray-50 transition"
                        >
                            <!-- Checkbox -->
                            <button
                                @click="toggleItemStatus(item)"
                                class="w-6 h-6 rounded-full border-2 border-gray-300 hover:border-green-500 flex-shrink-0"
                            ></button>

                            <!-- Photo -->
                            <div
                                v-if="item.photo_path"
                                @click="openPhotoModal(item)"
                                class="w-12 h-12 rounded-lg overflow-hidden flex-shrink-0 bg-gray-100 cursor-pointer hover:ring-2 hover:ring-green-500"
                            >
                                <img
                                    :src="`/storage/${item.photo_path}`"
                                    :alt="item.name"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div
                                v-else
                                class="w-12 h-12 rounded-lg bg-gray-200 flex items-center justify-center flex-shrink-0"
                            >
                                🛒
                            </div>

                            <!-- Nom et quantité -->
                            <div class="flex-1 min-w-0">
                                <span @click="openPhotoModal(item)" class="font-medium cursor-pointer block">{{ item.name }}</span>

                                <!-- Contrôle de quantité -->
                                <div v-if="list.status === 'active'" class="flex items-center gap-2 mt-2">
                                    <button
                                        @click="updateQuantity(item, -1)"
                                        :disabled="item.pivot.quantity <= 1"
                                        class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center font-bold"
                                    >
                                        −
                                    </button>
                                    <span class="text-sm font-medium min-w-[3rem] text-center">{{ item.pivot.quantity }}</span>
                                    <button
                                        @click="updateQuantity(item, 1)"
                                        class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center font-bold"
                                    >
                                        +
                                    </button>
                                </div>
                                <div v-else class="text-sm text-gray-500 mt-1">
                                    Quantité : {{ item.pivot.quantity }}
                                </div>
                            </div>

                            <!-- Actions -->
                            <div v-if="list.status === 'active'" class="flex gap-2 flex-shrink-0">
                                <button
                                    @click="markAsNotFound(item)"
                                    class="text-orange-500 hover:text-orange-600 px-3 py-1 rounded"
                                    title="Non trouvé"
                                >
                                    ❌
                                </button>
                                <button
                                    @click="removeItem(item)"
                                    class="text-red-500 hover:text-red-600 px-3 py-1 rounded"
                                    title="Supprimer"
                                >
                                    🗑️
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Articles trouvés -->
                <div v-if="foundItems.length > 0" class="mb-8">
                    <h3 class="text-lg font-semibold mb-4 text-green-600">
                        Trouvés ({{ foundItems.length }})
                    </h3>
                    <div class="bg-white rounded-lg shadow divide-y">
                        <div
                            v-for="item in foundItems"
                            :key="item.id"
                            class="p-4 flex items-center gap-4 opacity-60 hover:opacity-100 transition"
                        >
                            <!-- Checkbox checked -->
                            <button
                                @click="toggleItemStatus(item)"
                                class="w-6 h-6 rounded-full bg-green-500 flex-shrink-0 flex items-center justify-center text-white"
                            >
                                ✓
                            </button>

                            <!-- Photo -->
                            <div
                                v-if="item.photo_path"
                                @click="openPhotoModal(item)"
                                class="w-12 h-12 rounded-lg overflow-hidden flex-shrink-0 bg-gray-100 cursor-pointer hover:ring-2 hover:ring-green-500"
                            >
                                <img
                                    :src="`/storage/${item.photo_path}`"
                                    :alt="item.name"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div
                                v-else
                                class="w-12 h-12 rounded-lg bg-gray-200 flex items-center justify-center flex-shrink-0"
                            >
                                🛒
                            </div>

                            <!-- Nom et quantité -->
                            <div class="flex-1">
                                <span @click="openPhotoModal(item)" class="font-medium line-through cursor-pointer block">{{ item.name }}</span>
                                <span class="text-sm text-gray-500">Quantité : {{ item.pivot.quantity }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Articles non trouvés -->
                <div v-if="notFoundItems.length > 0" class="mb-8">
                    <h3 class="text-lg font-semibold mb-4 text-orange-600">
                        Non trouvés ({{ notFoundItems.length }})
                    </h3>
                    <div class="bg-white rounded-lg shadow divide-y">
                        <div
                            v-for="item in notFoundItems"
                            :key="item.id"
                            class="p-4 flex items-center gap-4 opacity-60 hover:opacity-100 transition"
                        >
                            <!-- Indicateur non trouvé -->
                            <div
                                class="w-6 h-6 rounded-full bg-orange-500 flex-shrink-0 flex items-center justify-center text-white text-sm"
                            >
                                ✕
                            </div>

                            <!-- Photo -->
                            <div
                                v-if="item.photo_path"
                                @click="openPhotoModal(item)"
                                class="w-12 h-12 rounded-lg overflow-hidden flex-shrink-0 bg-gray-100 cursor-pointer hover:ring-2 hover:ring-orange-500"
                            >
                                <img
                                    :src="`/storage/${item.photo_path}`"
                                    :alt="item.name"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div
                                v-else
                                class="w-12 h-12 rounded-lg bg-gray-200 flex items-center justify-center flex-shrink-0"
                            >
                                🛒
                            </div>

                            <!-- Nom et quantité -->
                            <div class="flex-1">
                                <span @click="openPhotoModal(item)" class="font-medium cursor-pointer block">{{ item.name }}</span>
                                <span class="text-sm text-gray-500">Quantité : {{ item.pivot.quantity }}</span>
                            </div>

                            <!-- Badge reporté -->
                            <span
                                v-if="item.pivot.carry_over"
                                class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs flex-shrink-0"
                            >
                Reporté
            </span>
                        </div>
                    </div>
                </div>


                <!-- Articles non trouvés -->
                <div v-if="notFoundItems.length > 0" class="mb-8">
                    <h3 class="text-lg font-semibold mb-4 text-orange-600">
                        Non trouvés ({{ notFoundItems.length }})
                    </h3>
                    <div class="bg-white rounded-lg shadow divide-y">
                        <div
                            v-for="item in notFoundItems"
                            :key="item.id"
                            class="p-4 flex items-center gap-4 opacity-60 hover:opacity-100 transition"
                        >
                            <!-- Indicateur non trouvé -->
                            <div
                                class="w-6 h-6 rounded-full bg-orange-500 flex-shrink-0 flex items-center justify-center text-white text-sm"
                            >
                                ✕
                            </div>

                            <!-- Photo -->
                            <div
                                v-if="item.photo_path"
                                @click="openPhotoModal(item)"
                                class="w-12 h-12 rounded-lg overflow-hidden flex-shrink-0 bg-gray-100 cursor-pointer hover:ring-2 hover:ring-orange-500"
                            >
                                <img
                                    :src="`/storage/${item.photo_path}`"
                                    :alt="item.name"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div
                                v-else
                                class="w-12 h-12 rounded-lg bg-gray-200 flex items-center justify-center flex-shrink-0"
                            >
                                🛒
                            </div>

                            <!-- Nom -->
                            <span @click="openPhotoModal(item)" class="flex-1 font-medium cursor-pointer">{{ item.name }}</span>

                            <!-- Badge reporté -->
                            <span
                                v-if="item.pivot.carry_over"
                                class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs"
                            >
                                Reporté
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Message si liste vide -->
                <div v-if="list.items.length === 0" class="text-center py-12 bg-white rounded-lg shadow">
                    <p class="text-gray-500 text-lg mb-4">Aucun article dans cette liste</p>
                    <button
                        @click="showAddModal = true"
                        class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg"
                    >
                        Ajouter un article
                    </button>
                </div>

                <!-- Boutons d'action -->
                <div v-if="list.status === 'active'" class="mt-8 flex gap-4">
                    <button
                        @click="completeList"
                        :disabled="list.items.length === 0"
                        class="flex-1 bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-medium disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        ✓ Terminer les courses
                    </button>
                    <button
                        @click="deleteList"
                        class="px-6 py-3 border border-red-300 text-red-600 hover:bg-red-50 rounded-lg"
                    >
                        Supprimer la liste
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal ajout d'article -->
        <div
            v-if="showAddModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
            @click.self="showAddModal = false"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <h3 class="text-xl font-bold mb-4">Ajouter un article</h3>
                <form @submit.prevent="addItem">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Nom de l'article
                        </label>
                        <input
                            v-model="addForm.name"
                            type="text"
                            placeholder="Ex: Lait, Pain, Tomates..."
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            required
                        />
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Photo (optionnel)
                        </label>
                        <input
                            type="file"
                            accept="image/*"
                            @change="handlePhotoChange"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                        />
                    </div>

                    <div class="flex gap-3">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            :disabled="addForm.processing"
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg disabled:opacity-50"
                        >
                            Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal article non trouvé -->
        <div
            v-if="showNotFoundModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
            @click.self="showNotFoundModal = false"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <h3 class="text-xl font-bold mb-4">Article non disponible</h3>
                <p class="mb-4 text-gray-600">
                    <strong>{{ currentItem?.name }}</strong> n'est pas disponible en magasin.
                </p>
                <div class="mb-6">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input
                            v-model="notFoundForm.carry_over"
                            type="checkbox"
                            class="w-5 h-5 text-green-500 rounded focus:ring-2 focus:ring-green-500"
                        />
                        <span>Reporter à la prochaine liste</span>
                    </label>
                </div>
                <div class="flex gap-3">
                    <button
                        type="button"
                        @click="showNotFoundModal = false"
                        class="flex-1 px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50"
                    >
                        Annuler
                    </button>
                    <button
                        @click="confirmNotFound"
                        class="flex-1 bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg"
                    >
                        Confirmer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal photo en grand -->
        <div
            v-if="showPhotoModal && currentItem?.photo_path"
            class="fixed inset-0 bg-black bg-opacity-80 flex items-center justify-center z-50 p-4"
            @click="showPhotoModal = false"
        >
            <div class="relative max-w-3xl max-h-full">
                <button
                    @click="showPhotoModal = false"
                    class="absolute -top-10 right-0 text-white text-3xl hover:text-gray-300"
                >
                    ✕
                </button>
                <img
                    :src="`/storage/${currentItem.photo_path}`"
                    :alt="currentItem.name"
                    class="max-w-full max-h-[80vh] rounded-lg object-contain"
                />
                <p class="text-white text-center mt-4 text-lg font-medium">{{ currentItem.name }}</p>
            </div>
        </div>

        <!-- Modal pré-liste -->
        <div
            v-if="showPrelistModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
            @click.self="showPrelistModal = false"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md max-h-[80vh] flex flex-col">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold">Pré-liste</h3>
                    <button
                        @click="showPrelistModal = false"
                        class="text-gray-500 hover:text-gray-700 text-2xl"
                    >
                        ✕
                    </button>
                </div>

                <div class="overflow-y-auto flex-1">
                    <div v-if="availableRecurringItems.length > 0" class="divide-y">
                        <div
                            v-for="item in availableRecurringItems"
                            :key="item.id"
                            class="py-3 flex items-center gap-3"
                        >
                            <!-- Photo -->
                            <div
                                v-if="item.photo_path"
                                class="w-10 h-10 rounded-lg overflow-hidden flex-shrink-0 bg-gray-100"
                            >
                                <img
                                    :src="`/storage/${item.photo_path}`"
                                    :alt="item.name"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div
                                v-else
                                class="w-10 h-10 rounded-lg bg-gray-200 flex items-center justify-center flex-shrink-0 text-sm"
                            >
                                🛒
                            </div>

                            <!-- Nom -->
                            <span class="flex-1 font-medium">{{ item.name }}</span>

                            <!-- Bouton ajouter -->
                            <button
                                @click="addFromPrelist(item)"
                                class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded-lg text-sm"
                            >
                                + Ajouter
                            </button>
                        </div>
                    </div>

                    <div v-else-if="recurringItems.length === 0" class="text-center py-8 text-gray-500">
                        <p>Aucun article dans la pré-liste</p>
                    </div>

                    <div v-else class="text-center py-8 text-gray-500">
                        <p>Tous les articles de la pré-liste sont déjà dans cette liste</p>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t">
                    <button
                        @click="showPrelistModal = false"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50"
                    >
                        Fermer
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
