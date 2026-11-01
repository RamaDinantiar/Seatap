/**
 * Atribusi foto area dari Wikimedia Commons (wajib untuk lisensi CC BY / BY-SA).
 * Kunci = image_path area. Foto area lain milik Seatap (ekspor Figma).
 */
export const AREA_PHOTO_CREDITS: Record<string, { place: string; author: string; license: string; source: string }> = {
    '/images/area/area-itb.jpg': { place: 'ITB', author: 'A2613', license: 'CC BY-SA 4.0', source: 'https://commons.wikimedia.org/wiki/File:A2613-ITB-Aula_barat_4.jpg' },
    '/images/area/area-ugm.jpg': {
        place: 'UGM',
        author: 'Alharomain354',
        license: 'CC BY-SA 4.0',
        source: 'https://commons.wikimedia.org/wiki/File:Fasad_Depan_Balairung_UGM.jpg',
    },
    '/images/area/area-kuningan.jpg': {
        place: 'Kuningan',
        author: 'Nanami976',
        license: 'CC BY-SA 4.0',
        source: 'https://commons.wikimedia.org/wiki/File:Kuningan_Skyline_from_Transjakarta_Corridor_13.jpg',
    },
    '/images/area/area-binus.jpg': {
        place: 'BINUS',
        author: 'Ivan Akira',
        license: 'CC BY-SA 3.0',
        source: 'https://commons.wikimedia.org/wiki/File:Anggrek_Campus_-_Bina_Nusantara_University.JPG',
    },
    '/images/area/area-unpad.jpg': {
        place: 'UNPAD',
        author: 'Medelam',
        license: 'CC BY-SA 4.0',
        source: 'https://commons.wikimedia.org/wiki/File:Rectorate_of_University_of_Padjadjaran.jpg',
    },
    '/images/area/area-upnvj.jpg': {
        place: 'UPNVJ',
        author: 'Kocengbarbar934',
        license: 'CC BY-SA 4.0',
        source: 'https://commons.wikimedia.org/wiki/File:UPN_Veteran_Jakarta_Kampus_B.png',
    },
};
