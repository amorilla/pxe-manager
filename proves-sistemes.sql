INSERT INTO `pxe_systems` (name, label, distro, boot_type, kernel_ver, boot_params, created_by, created_at, updated_at) VALUES
('fedora43-nfs','fedora 43 (NFS)','fedora','nfs',NULL,'root=nfs:${server_ip}:${manager_path}/fedora43-nfs/rootfs ip=dhcp rd.neednet=1 locale=ca_ES vconsole.keymap=es quiet',1,'2026-04-30 18:59:25','2026-05-01 18:39:53'),
('fedora42-nfs','fedora 42 (NFS)','fedora','nfs',NULL,'root=nfs:${server_ip}:${manager_path}/fedora42-nfs/rootfs ip=dhcp rd.neednet=1 locale=ca_ES vconsole.keymap=es quiet',1,'2026-04-30 19:06:58','2026-05-01 18:36:05'),
('ubuntu24-nfs','ubuntu 24 (NFS)','ubuntu','nfs',NULL,'root=/dev/nfs boot=casper netboot=nfs nfsroot=${server_ip}:${manager_path}/ubuntu24-nfs/rootfs ip=dhcp locale=ca_ES keyboard-configuration/layoutcode=es quiet splash',1,'2026-04-30 19:08:14','2026-05-01 18:40:00'),
('ubuntu24-squashfs','ubuntu 24','ubuntu','squashfs',NULL,'boot=casper netboot=url url=http://${server_ip}/lives/ubuntu24-squashfs/squashfs.img quiet splash',1,'2026-04-30 19:17:36','2026-05-01 18:40:02'),
('fedora42-squashfs','fedora 42','fedora','squashfs',NULL,'root=live:http://${server_ip}/lives/fedora42-squashfs/squashfs.img rd.live.image rd.live.overlay.overlayfs quiet',1,'2026-05-01 17:06:55','2026-05-01 18:39:51'),
('fedora43-squashfs','fedora 43','fedora','squashfs',NULL,'root=live:http://${server_ip}/lives/fedora43-squashfs/squashfs.img rd.live.image rd.live.overlay.overlayfs quiet',1,'2026-05-01 17:06:55','2026-05-01 18:39:56');

