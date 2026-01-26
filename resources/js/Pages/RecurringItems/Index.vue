<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    items: Array,
});

const showAddModal = ref(false);

const form = useForm({
    name: '',
    photo: null,
});

const addItem = () => {
    form.post(route('recurring-items.store'), {
        onSuccess: () => {
            form.reset();
            showAddModal.value = false;
        },
    });
};

const handlePhotoChange = (event) => {
    form.photo = event.target.files[0];
};

const deleteItem = (item) => {
    if (confirm(`Supprimer "${item.name}" de la pré-liste ?`)) {
        router.delete(route('recurring-items.destroy', item.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Pré-liste" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Pré-liste
                </h2>
                <button
                    @click="showAddModal = true"
                    class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg flex items-center gap-2"
                >
                    <span>➕</span>
                    <span>Ajouter</span>
                </button>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <!-- Navigation tabs -->
                <div class="mb-6 flex gap-4 border-b">
                    <Link
                        :href="route('shopping-lists.index')"
                        class="px-4 py-2 border-b-2 border-transparent font-medium text-gray-600 hover:text-gray-800"
                    >
                        Mes listes
                    </Link>
                    <Link
                        :href="route('recurring-items.index')"
                        class="px-4 py-2 border-b-2 border-green-500 font-medium text-green-600"
                    >
                        Pré-liste
                    </Link>
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                    <p class="text-sm text-blue-800">
                        ℹ️ Ces articles seront suggérés automatiquement au début de chaque nouvelle liste de courses.
                    </p>
                </div>

                <!-- Liste des articles récurrents -->
                <div v-if="items.length > 0" class="bg-white rounded-lg shadow divide-y">
                    <div
                        v-for="item in items"
                        :key="item.id"
                        class="p-4 flex items-center gap-4 hover:bg-gray-50 transition"
                    >
                        <!-- Photo -->
                        <div
                            v-if="item.photo_path"
                            class="w-12 h-12 rounded-lg overflow-hidden flex-shrink-0 bg-gray-100"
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
                        <span class="flex-1 font-medium">{{ item.name }}</span>

                        <!-- Actions -->
                        <button
                            @click="deleteItem(item)"
                            class="text-red-500 hover:text-red-600 px-3 py-1 rounded"
                            title="Supprimer"
                        >
                            🗑️
                        </button>
                    </div>
                </div>

                <!-- Message si vide -->
                <div v-else class="text-center py-12 bg-white rounded-lg shadow">
                    <p class="text-gray-500 text-lg mb-4">Aucun article dans la pré-liste</p>
                    <button
                        @click="showAddModal = true"
                        class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg"
                    >
                        Ajouter un article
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
                <h3 class="text-xl font-bold mb-4">Ajouter à la pré-liste</h3>
                <form @submit.prevent="addItem">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Nom de l'article
                        </label>
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Ex: Lait, Pain, Œufs..."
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
                            :disabled="form.processing"
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg disabled:opacity-50"
                        >
                            Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
