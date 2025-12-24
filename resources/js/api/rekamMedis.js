import request from '@/utils/request'
import Resource from '@/api/resource'

class RekamMedisResource extends Resource {
  constructor() {
    super('rekam-medis')
  }

  list(params) {
    return request({
      url: '/' + this.uri,
      method: 'get',
      params
    })
  }

  show(id) {
    return request({
      url: '/' + this.uri + '/' + id,
      method: 'get'
    })
  }

  store(data) {
    return request({
      url: '/' + this.uri,
      method: 'post',
      data
    })
  }

  update(id, data) {
    return request({
      url: '/' + this.uri + '/' + id,
      method: 'put',
      data
    })
  }

  destroy(id) {
    return request({
      url: '/' + this.uri + '/' + id,
      method: 'delete'
    })
  }

  // Simpan histori dari perawat/dokter
  storeHistori(data) {
    return request({
      url: '/' + this.uri + '-histori',
      method: 'post',
      data
    })
  }

  // Ambil histori lengkap dari admin, perawat, dokter
  getHistori(id) {
    return request({
      url: '/' + this.uri + '-histori/' + id,
      method: 'get'
    })
  }

  // Cek validasi diagnosis
  checkValidation(id) {
    return request({
      url: '/' + this.uri + '/validation/' + id,
      method: 'get'
    })
  }
}

export { RekamMedisResource as default }
