# Octavio plugin

Local control of the Octavio Bridge and the Octavio StreamG2, without any
cloud.

## Configuration

1. Give the product a DHCP reservation.
2. Add an equipment, enter the product's IP address and save: the plugin
   detects the model and creates the commands.
3. Password: only if it was turned on in the Octavio app (Advanced settings,
   Home automation).
4. Check that the plugin daemon is started (plugin page): it reads the state
   of each product every second.

## Commands

- Both products: power/standby, volume (set, +, -), mute, play, pause, next,
  previous, title, artist, album, product status.
- Both products, settings: maximum volume, volume on startup ("Keep previous
  volume" or a fixed volume).
- Bridge: input, preset (with the names given in the Octavio app), night
  mode, loudness, spatial mode, room calibration, optical input format,
  preset at startup and preset per input (a preset can be tied to one input
  only).
- Bridge with THX: spatial algorithm (StereoToSpatial by IRCAM or THX
  Spatial Audio). The commands appear by themselves as soon as THX is
  turned on on the product.

The Input info shows the name of the input (Optical, RCA 1, RCA 2, USB-C,
Streaming). The Preset info shows the name of the preset, or "Modified
settings" when no stored preset is active; the names are read again every
minute.

In standby, the product refuses volume, mute and sound settings; selecting an
input or a preset turns it on.
