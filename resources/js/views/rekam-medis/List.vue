<template>
    <div class="app-container scroll-y">
      <div class="filter-container">
        <!-- Role Selector untuk Super Admin Testing -->
        <div style="display: inline-block; margin-right: 15px">
          <label style="margin-right: 8px; font-weight: 500; color: #606266">
            🎭 Mode Testing:
          </label>
          <el-select
            v-model="currentRole"
            placeholder="Pilih Role"
            style="width: 180px"
            @change="updateTableActions"
          >
            <el-option label="Admin RS" value="admin_rs">
              <span>🏥 Admin RS</span>
            </el-option>
            <el-option label="Perawat" value="perawat">
              <span>👩‍⚕️ Perawat</span>
            </el-option>
            <el-option label="Dokter" value="dokter">
              <span>👨‍⚕️ Dokter</span>
            </el-option>
          </el-select>
        </div>

        <el-input
          v-model="params.keyword"
          placeholder="Nama Pasien / Poliklinik"
          style="width: 220px"
          class="filter-item"
          @keyup.enter.native="handleFilter"
        />

        <el-button
          class="filter-item"
          type="primary"
          :icon="Search"
          @click="handleFilter"
        >
          Cari
        </el-button>

        <el-button
          class="filter-item"
          type="primary"
          :icon="Plus"
          @click="handleCreate"
          v-if="currentRole === 'admin_rs'"
        >
          Tambah Data Baru
        </el-button>
      </div>

      <!-- Info Role Aktif -->
      <el-alert
        :title="getRoleInfo()"
        :type="getRoleType()"
        style="margin-bottom: 15px"
        :closable="false"
      >
        <template #default>
          <div style="font-size: 13px">
            {{ getRoleDescription() }}
          </div>
        </template>
      </el-alert>

      <custom-table
        :table-data="tableData"
        :table-column="basicColumn"
        :table-option="tableOption"
        :pagination="pagination"
        :paginate="true"
        :page-sizes="pageSizes"
        :loading="loading"
        @table-action="tableActions"
        @set-params="setParams"
      >
        <template #jenis="{ row }">
          <el-tag type="success" v-if="row.jenis === 1">
            Rawat Jalan
          </el-tag>
          <el-tag type="warning" v-else>
            Rawat Inap
          </el-tag>
        </template>

        <template #status_validasi="{ row }">
          <el-tag v-if="row.status_validasi === 'menunggu'" type="info">
            Menunggu
          </el-tag>
          <el-tag v-else-if="row.status_validasi === 'sebagian'" type="warning">
            Sebagian
          </el-tag>
          <el-tag v-else-if="row.status_validasi === 'cocok'" type="success">
            ✓ Cocok
          </el-tag>
          <el-tag v-else-if="row.status_validasi === 'tidak_cocok'" type="danger">
            ✗ Tidak Cocok
          </el-tag>
        </template>
      </custom-table>

      <!-- Dialog Form Input Admin RS -->
      <el-dialog title="Tambah Rekam Medis Baru" v-model="dialogFormVisible" width="500px">
        <div v-loading="saving">
          <el-form
            ref="refForm"
            :model="newRekam"
            :rules="rules"
            label-width="140px"
          >
            <el-form-item label="Nama Pasien" prop="name">
              <el-input v-model="newRekam.name" />
            </el-form-item>

            <el-form-item label="Poliklinik" prop="poli">
              <el-input v-model="newRekam.poli" />
            </el-form-item>

            <el-form-item label="DJPJ" prop="djpj">
              <el-input v-model="newRekam.djpj" />
            </el-form-item>

            <el-form-item label="Diagnosis Awal" prop="diagnosis">
              <el-input
                v-model="newRekam.diagnosis"
                type="textarea"
                maxlength="255"
                show-word-limit
                placeholder="Diagnosis dari Admin RS"
              />
            </el-form-item>

            <el-form-item label="Penjamin" prop="penjamin">
              <el-select v-model="newRekam.penjamin" placeholder="Pilih">
                <el-option
                  v-for="item in penjaminCombo"
                  :key="item"
                  :label="item"
                  :value="item"
                />
              </el-select>
            </el-form-item>

            <el-form-item label="SEP">
              <el-radio-group v-model="newRekam.sep">
                <el-radio :label="1">Ya</el-radio>
                <el-radio :label="0">Tidak</el-radio>
              </el-radio-group>
            </el-form-item>

            <el-form-item label="Jenis Perawatan">
              <el-radio-group v-model="newRekam.jenis">
                <el-radio :label="0">Rawat Inap</el-radio>
                <el-radio :label="1">Rawat Jalan</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-form>

          <div class="dialog-footer">
            <el-button @click="dialogFormVisible = false">
              Batal
            </el-button>
            <el-button type="primary" @click="saveData">
              Simpan
            </el-button>
          </div>
        </div>
      </el-dialog>

      <!-- Dialog Input Perawat/Dokter -->
      <el-dialog
        :title="getInputDialogTitle()"
        v-model="dialogInputVisible"
        width="600px"
      >
        <div v-loading="saving">
          <el-alert
            :title="`Input sebagai ${currentRole === 'perawat' ? 'PERAWAT' : 'DOKTER'}`"
            :type="currentRole === 'perawat' ? 'success' : 'warning'"
            style="margin-bottom: 20px"
            :closable="false"
          />

          <el-form
            ref="refInputForm"
            :model="inputData"
            :rules="inputRules"
            label-width="160px"
          >
            <el-form-item label="Nama Pasien">
              <el-input v-model="selectedRekam.name" disabled />
            </el-form-item>

            <el-form-item label="Poliklinik">
              <el-input v-model="selectedRekam.poli" disabled />
            </el-form-item>

            <el-form-item label="DJPJ">
              <el-input v-model="selectedRekam.djpj" disabled />
            </el-form-item>

            <el-divider>Diagnosis yang Sudah Ada</el-divider>

            <el-form-item label="Diagnosis Admin RS">
              <el-input
                v-model="selectedRekam.diagnosis"
                type="textarea"
                disabled
                :rows="2"
              />
            </el-form-item>

            <el-divider />

            <el-form-item
              :label="`Diagnosis ${currentRole === 'perawat' ? 'Perawat' : 'Dokter'}`"
              prop="diagnosis"
            >
              <el-input
                v-model="inputData.diagnosis"
                type="textarea"
                maxlength="255"
                show-word-limit
                :placeholder="`Masukkan diagnosis ${currentRole === 'perawat' ? 'perawat' : 'dokter'}`"
                :rows="3"
              />
              <div style="font-size: 12px; color: #909399; margin-top: 5px">
                💡 Tip: Usahakan diagnosis sama dengan Admin RS untuk validasi BPJS
              </div>
            </el-form-item>

            <!-- <el-form-item label="Catatan Tambahan">
              <el-input
                v-model="inputData.catatan"
                type="textarea"
                maxlength="500"
                show-word-limit
                :rows="3"
                placeholder="Catatan klinis, observasi, atau rekomendasi (opsional)"
              />
            </el-form-item> -->
          </el-form>

          <div class="dialog-footer">
            <el-button @click="dialogInputVisible = false">
              Batal
            </el-button>
            <el-button type="primary" @click="saveInput">
              Simpan Input {{ currentRole === 'perawat' ? 'Perawat' : 'Dokter' }}
            </el-button>
          </div>
        </div>
      </el-dialog>

      <!-- Dialog Histori & Validasi -->
      <el-dialog
        title="Histori & Validasi Diagnosis"
        v-model="dialogHistoriVisible"
        width="850px"
      >
        <div v-loading="loadingHistori">
          <el-descriptions :column="2" border>
            <el-descriptions-item label="Nama Pasien">
              {{ selectedRekam.name }}
            </el-descriptions-item>
            <el-descriptions-item label="Poliklinik">
              {{ selectedRekam.poli }}
            </el-descriptions-item>
            <el-descriptions-item label="DJPJ">
              {{ selectedRekam.djpj }}
            </el-descriptions-item>
            <el-descriptions-item label="Penjamin">
              <el-tag :type="selectedRekam.penjamin === 'BPJS' ? 'success' : 'info'">
                {{ selectedRekam.penjamin }}
              </el-tag>
            </el-descriptions-item>
          </el-descriptions>

          <el-divider>Diagnosis dari Masing-masing Role</el-divider>

          <el-card class="histori-card" v-if="historiData.admin" shadow="hover">
            <template #header>
              <div class="card-header">
                <span><el-tag type="primary" size="large">🏥 Admin RS</el-tag></span>
                <span class="date">{{ formatDate(historiData.admin.created_at) }}</span>
              </div>
            </template>
            <p><strong>Diagnosis:</strong> {{ historiData.admin.diagnosis }}</p>
          </el-card>

          <el-card class="histori-card" v-if="historiData.perawat" shadow="hover">
            <template #header>
              <div class="card-header">
                <span><el-tag type="success" size="large">👩‍⚕️ Perawat</el-tag></span>
                <span class="date">{{ formatDate(historiData.perawat.created_at) }}</span>
              </div>
            </template>
            <p><strong>Diagnosis:</strong> {{ historiData.perawat.diagnosis }}</p>
            <!-- <p v-if="historiData.perawat.catatan" style="margin-top: 10px">
              <strong>Catatan:</strong> {{ historiData.perawat.catatan }}
            </p> -->
          </el-card>

          <el-card class="histori-card" v-if="historiData.dokter" shadow="hover">
            <template #header>
              <div class="card-header">
                <span><el-tag type="warning" size="large">👨‍⚕️ Dokter</el-tag></span>
                <span class="date">{{ formatDate(historiData.dokter.created_at) }}</span>
              </div>
            </template>
            <p><strong>Diagnosis:</strong> {{ historiData.dokter.diagnosis }}</p>
            <!-- <p v-if="historiData.dokter.catatan" style="margin-top: 10px">
              <strong>Catatan:</strong> {{ historiData.dokter.catatan }}
            </p> -->
          </el-card>

          <!-- Alert jika ada yang belum input -->
          <el-alert
            v-if="!historiData.admin || !historiData.perawat || !historiData.dokter"
            title="Input Belum Lengkap"
            type="info"
            :closable="false"
            style="margin: 20px 0"
          >
            <template #default>
              <div>Menunggu input dari:</div>
              <ul style="margin: 10px 0 0 20px">
                <li v-if="!historiData.admin">🏥 Admin RS</li>
                <li v-if="!historiData.perawat">👩‍⚕️ Perawat</li>
                <li v-if="!historiData.dokter">👨‍⚕️ Dokter</li>
              </ul>
            </template>
          </el-alert>

          <el-divider>Hasil Validasi</el-divider>

          <el-alert
            :title="validationResult.title"
            :type="validationResult.type"
            :description="validationResult.description"
            show-icon
            :closable="false"
          />

          <div v-if="validationResult.details" class="validation-details">
            <h4>Detail Perbandingan Diagnosis:</h4>
            <ul>
              <li v-for="(detail, index) in validationResult.details" :key="index">
                {{ detail }}
              </li>
            </ul>
          </div>
        </div>

        <template #footer>
          <el-button @click="dialogHistoriVisible = false">Tutup</el-button>
        </template>
      </el-dialog>
    </div>
  </template>

  <script>
  import { ref, reactive, toRefs, onMounted, computed } from 'vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { Search, Plus } from '@element-plus/icons-vue'
  import CustomTable from '@/components/CustomTable.vue'
  import RekamMedisResource from '@/api/rekamMedis'

  export default {
    components: { CustomTable },
    setup () {
      const rekamResource = new RekamMedisResource()
      const refForm = ref(null)
      const refInputForm = ref(null)

      // Current role untuk testing (default Admin RS)
      const currentRole = ref('admin_rs')

      const state = reactive({
        loading: false,
        saving: false,
        loadingHistori: false,

        tableData: [],
        pagination: {
          total: 0,
          currentPage: 1,
          pageSize: 10
        },

        pageSizes: [10, 20, 50],

        params: {
          page: 1,
          per_page: 10,
          keyword: ''
        },

        dialogFormVisible: false,
        dialogInputVisible: false,
        dialogHistoriVisible: false,

        newRekam: {
          name: '',
          poli: '',
          djpj: '',
          diagnosis: '',
          penjamin: '',
          sep: 1,
          jenis: 1
        },

        selectedRekam: {},

        inputData: {
          diagnosis: '',
        //   catatan: ''
        },

        historiData: {
          admin: null,
          perawat: null,
          dokter: null
        },

        penjaminCombo: ['BPJS', 'Swasta', 'Asuransi'],

        rules: {
          name: [
            { required: true, message: 'Nama pasien wajib diisi', trigger: 'blur' }
          ],
          poli: [
            { required: true, message: 'Poliklinik wajib diisi', trigger: 'blur' }
          ],
          djpj: [
            { required: true, message: 'DJPJ wajib diisi', trigger: 'blur' }
          ],
          diagnosis: [
            { required: true, message: 'Diagnosis wajib diisi', trigger: 'blur' }
          ],
          penjamin: [
            { required: true, message: 'Penjamin wajib dipilih', trigger: 'change' }
          ]
        },

        inputRules: {
          diagnosis: [
            { required: true, message: 'Diagnosis wajib diisi', trigger: 'blur' }
          ]
        },

        basicColumn: [
          { prop: 'id', label: 'ID', width: 80 },
          { prop: 'name', label: 'Nama Pasien', width: 150 },
          { prop: 'poli', label: 'Poliklinik', width: 120 },
          { prop: 'djpj', label: 'DJPJ', width: 120 },
          { prop: 'penjamin', label: 'Penjamin', width: 100 },
          { prop: 'jenis', label: 'Jenis', slot: true, width: 120 },
          { prop: 'status_validasi', label: 'Status Validasi', slot: true, width: 140 }
        ],

        tableOption: {
          fixed: 'right',
          label: 'Aksi',
          width: 300,
          item_actions: []
        }
      })

      // Get role info untuk alert
      const getRoleInfo = () => {
        const roleMap = {
          admin_rs: '🏥 Mode: Admin Rumah Sakit',
          perawat: '👩‍⚕️ Mode: Perawat',
          dokter: '👨‍⚕️ Mode: Dokter'
        }
        return roleMap[currentRole.value]
      }

      const getRoleType = () => {
        const typeMap = {
          admin_rs: 'primary',
          perawat: 'success',
          dokter: 'warning'
        }
        return typeMap[currentRole.value]
      }

      const getRoleDescription = () => {
        const descMap = {
          admin_rs: 'Anda dapat menambah data rekam medis baru dan menghapus data',
          perawat: 'Anda dapat menambahkan input diagnosis sebagai perawat',
          dokter: 'Anda dapat menambahkan input diagnosis sebagai dokter'
        }
        return descMap[currentRole.value]
      }

      const getInputDialogTitle = () => {
        return currentRole.value === 'perawat'
          ? '👩‍⚕️ Input Diagnosis Perawat'
          : '👨‍⚕️ Input Diagnosis Dokter'
      }

      // Update table actions based on role
      const updateTableActions = () => {
        const actions = [
          { name: 'histori', type: 'info', icon: 'Document', label: 'Histori' }
        ]

        if (currentRole.value === 'admin_rs') {
          actions.push({ name: 'delete', type: 'danger', icon: 'Delete', label: 'Hapus' })
        } else if (currentRole.value === 'perawat') {
          actions.push({
            name: 'input_perawat',
            type: 'success',
            icon: 'Edit',
            label: '👩‍⚕️ Input'
          })
        } else if (currentRole.value === 'dokter') {
          actions.push({
            name: 'input_dokter',
            type: 'warning',
            icon: 'Edit',
            label: '👨‍⚕️ Input'
          })
        }

        state.tableOption.item_actions = actions
      }

      // Computed untuk validation result
      const validationResult = computed(() => {
        const { admin, perawat, dokter } = state.historiData

        if (!admin || !perawat || !dokter) {
          const missing = []
          if (!admin) missing.push('Admin RS')
          if (!perawat) missing.push('Perawat')
          if (!dokter) missing.push('Dokter')

          return {
            title: 'Menunggu Input Lengkap',
            type: 'info',
            description: `Belum semua role melakukan input. Menunggu: ${missing.join(', ')}`
          }
        }

        // Normalisasi diagnosis untuk perbandingan
        const normalize = (text) => text.toLowerCase().trim().replace(/\s+/g, ' ')

        const diagAdmin = normalize(admin.diagnosis)
        const diagPerawat = normalize(perawat.diagnosis)
        const diagDokter = normalize(dokter.diagnosis)

        // Cek kecocokan
        const adminPerawat = diagAdmin === diagPerawat
        const adminDokter = diagAdmin === diagDokter
        const perawatDokter = diagPerawat === diagDokter

        const details = []

        if (adminPerawat && adminDokter && perawatDokter) {
          return {
            title: '✅ Diagnosis Cocok - Valid untuk BPJS!',
            type: 'success',
            description: 'Semua diagnosis dari Admin RS, Perawat, dan Dokter cocok. Data valid untuk klaim BPJS.',
            details: [
              '✓ Diagnosis Admin RS = Perawat',
              '✓ Diagnosis Admin RS = Dokter',
              '✓ Diagnosis Perawat = Dokter'
            ]
          }
        }

        // Ada yang tidak cocok
        if (!adminPerawat) details.push('✗ Diagnosis Admin RS ≠ Perawat')
        else details.push('✓ Diagnosis Admin RS = Perawat')

        if (!adminDokter) details.push('✗ Diagnosis Admin RS ≠ Dokter')
        else details.push('✓ Diagnosis Admin RS = Dokter')

        if (!perawatDokter) details.push('✗ Diagnosis Perawat ≠ Dokter')
        else details.push('✓ Diagnosis Perawat = Dokter')

        return {
          title: '❌ Diagnosis Tidak Cocok!',
          type: 'error',
          description: 'Terdapat perbedaan diagnosis antar role. Data perlu diverifikasi ulang untuk klaim BPJS.',
          details
        }
      })

      const getList = () => {
        state.loading = true
        rekamResource.list(state.params).then(res => {
          state.tableData = res.data
          state.pagination = res.meta
        }).finally(() => {
          state.loading = false
        })
      }

      const handleFilter = () => {
        state.params.page = 1
        getList()
      }

      const setParams = (key, value) => {
        state.params[key] = value
        if (key !== 'page') state.params.page = 1
        getList()
      }

      const handleCreate = () => {
        if (currentRole.value !== 'admin_rs') {
          ElMessage.warning('Hanya Admin RS yang dapat menambah data rekam medis baru')
          return
        }
        resetForm()
        state.dialogFormVisible = true
      }

      const resetForm = () => {
        state.newRekam = {
          name: '',
          poli: '',
          djpj: '',
          diagnosis: '',
          penjamin: '',
          sep: 1,
          jenis: 1
        }
        refForm.value?.clearValidate()
      }

      const saveData = () => {
        refForm.value.validate(valid => {
          if (!valid) return

          state.saving = true

          const payload = {
            ...state.newRekam,
            role_type: 'admin'
          }

          rekamResource.store(payload)
            .then(() => {
              ElMessage.success('Rekam medis berhasil disimpan')
              state.dialogFormVisible = false
              getList()
            })
            .finally(() => {
              state.saving = false
            })
        })
      }

      const handleInputRole = (row, role) => {
        state.selectedRekam = { ...row }
        state.inputData = {
          diagnosis: '',
        //   catatan: ''
        }
        state.dialogInputVisible = true
        refInputForm.value?.clearValidate()
      }

      const saveInput = () => {
        refInputForm.value.validate(valid => {
          if (!valid) return

          state.saving = true

          const payload = {
            rekam_medis_id: state.selectedRekam.id,
            role_type: currentRole.value,
            diagnosis: state.inputData.diagnosis,
            // catatan: state.inputData.catatan
          }

          rekamResource.storeHistori(payload)
            .then(() => {
              const roleLabel = currentRole.value === 'perawat' ? 'Perawat' : 'Dokter'
              ElMessage.success(`Diagnosis ${roleLabel} berhasil disimpan`)
              state.dialogInputVisible = false
              getList()
            })
            .finally(() => {
              state.saving = false
            })
        })
      }

      const showHistori = (row) => {
        state.selectedRekam = { ...row }
        state.loadingHistori = true
        state.dialogHistoriVisible = true

        rekamResource.getHistori(row.id)
          .then(res => {
            // Handle response dengan fallback
            const data = res.data || {}

            state.historiData = {
              admin: data.admin || null,
              perawat: data.perawat || null,
              dokter: data.dokter || null
            }

            console.log('Histori data:', state.historiData)
          })
          .catch(error => {
            console.error('Error loading histori:', error)
            ElMessage.error('Gagal memuat histori')
            state.historiData = {
              admin: null,
              perawat: null,
              dokter: null
            }
          })
          .finally(() => {
            state.loadingHistori = false
          })
      }

      const tableActions = (action, row) => {
        if (action === 'delete') {
          ElMessageBox.confirm(
            `Hapus rekam medis ${row.name}?`,
            'Konfirmasi',
            { type: 'warning' }
          ).then(() => {
            rekamResource.destroy(row.id).then(() => {
              ElMessage.success('Data berhasil dihapus')
              getList()
            })
          })
        } else if (action === 'input_perawat' || action === 'input_dokter') {
          handleInputRole(row, currentRole.value)
        } else if (action === 'histori') {
          showHistori(row)
        }
      }

      const formatDate = (dateString) => {
        if (!dateString) return '-'
        const date = new Date(dateString)
        return date.toLocaleString('id-ID')
      }

      onMounted(() => {
        updateTableActions()
        getList()
      })

      return {
        ...toRefs(state),
        refForm,
        refInputForm,
        currentRole,
        validationResult,
        Search,
        Plus,
        getRoleInfo,
        getRoleType,
        getRoleDescription,
        getInputDialogTitle,
        handleFilter,
        setParams,
        handleCreate,
        saveData,
        saveInput,
        tableActions,
        formatDate,
        updateTableActions
      }
    }
  }
  </script>

  <style scoped>
  .dialog-footer {
    text-align: right;
    margin-top: 20px;
  }

  .histori-card {
    margin-bottom: 15px;
  }

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .date {
    font-size: 12px;
    color: #909399;
  }

  .validation-details {
    margin-top: 20px;
    padding: 15px;
    background-color: #f5f7fa;
    border-radius: 4px;
  }

  .validation-details h4 {
    margin-top: 0;
    margin-bottom: 10px;
  }

  .validation-details ul {
    margin: 0;
    padding-left: 20px;
  }

  .validation-details li {
    margin-bottom: 5px;
  }

  .filter-container {
    margin-bottom: 15px;
  }
  </style>
